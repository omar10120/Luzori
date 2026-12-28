@extends('layouts/layoutMaster')
@section('title', $title)
@section('content')
<div class="luzori-page">
    @include('CenterUser.SubViews.Cafe.partials.alerts')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="lz-page-title mb-0">{{ $title }}</h1>
        <select id="cafe-order-type" class="form-select" style="max-width: 12rem;">
            <option value="takeaway">{{ __('field.cafe_takeaway') }}</option>
            <option value="dine_in">{{ __('field.cafe_dine_in') }}</option>
        </select>
    </div>
    <div class="row g-3">
        <div class="col-lg-8">
            @foreach($catalog as $category)
                <h5 class="mt-3">{{ $category['name'] }}</h5>
                <div class="row g-2">
                    @foreach($category['items'] as $item)
                        <div class="col-md-4">
                            <button type="button" class="btn btn-outline-secondary w-100 text-start cafe-item {{ $item['is_available'] ? '' : 'disabled' }}"
                                data-item='@json($item)' {{ $item['is_available'] ? '' : 'disabled' }}>
                                <strong>{{ $item['name'] }}</strong><br>
                                <span>{{ number_format($item['price'], 2) }} {{ trim(get_currency()) }}</span>
                            </button>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
        <div class="col-lg-4">
            <div class="card p-3">
                <h5>{{ __('field.cart') }}</h5>
                <div id="cafe-cart"></div>
                <div class="fw-bold mt-2">{{ __('field.total') }}: <span id="cafe-total">0.00</span></div>
                <div class="mt-3">
                    <select id="cafe-pay-method" class="form-select mb-2">
                        @foreach($paymentMethods as $method)
                            <option value="{{ $method->id }}" data-name="{{ $method->name }}">{{ $method->name }}</option>
                        @endforeach
                    </select>
                    <button type="button" id="cafe-pay" class="btn btn-luzori-primary w-100">{{ __('field.cafe_pay') }}</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('page-script')
<script>
(() => {
    const branchId = {{ (int) $branchId }};
    let order = @json($draft);
    const cartEl = document.getElementById('cafe-cart');
    const totalEl = document.getElementById('cafe-total');
    const csrf = '{{ csrf_token() }}';

    function render() {
        const items = order?.items || [];
        cartEl.innerHTML = items.map(line => `<div class="d-flex justify-content-between border-bottom py-1"><span>${line.item_name} x${line.quantity}</span><span>${Number(line.line_total).toFixed(2)}</span></div>`).join('') || '<div class="text-muted">{{ __('field.cafe_no_orders') }}</div>';
        totalEl.textContent = Number(order?.total || 0).toFixed(2);
    }

    async function ensureOrder() {
        if (order?.id) return order;
        const res = await fetch('{{ route('center_user.cafe.pos.start') }}', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
            body: JSON.stringify({branch_id: branchId, order_type: document.getElementById('cafe-order-type').value})
        });
        const json = await res.json();
        order = json.order;
        return order;
    }

    document.querySelectorAll('.cafe-item').forEach(btn => {
        btn.addEventListener('click', async () => {
            const item = JSON.parse(btn.dataset.item);
            let variantId = null;
            if (item.variants?.length) {
                variantId = item.variants[0].id;
            }
            const modifierIds = [];
            (item.modifier_groups || []).forEach(group => {
                if (group.is_required && group.modifiers?.[0]) modifierIds.push(group.modifiers[0].id);
            });
            await ensureOrder();
            const res = await fetch(`{{ url('center_user/cafe/pos') }}/${order.id}/line`, {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
                body: JSON.stringify({menu_item_id: item.id, variant_id: variantId, quantity: 1, modifier_ids: modifierIds})
            });
            const json = await res.json();
            if (!json.success && json.message) { alert(json.message); return; }
            order = json.order;
            render();
        });
    });

    document.getElementById('cafe-pay').addEventListener('click', async () => {
        if (!order?.id) return;
        const method = document.getElementById('cafe-pay-method');
        const key = (crypto.randomUUID ? crypto.randomUUID() : String(Date.now()));
        const res = await fetch(`{{ url('center_user/cafe/pos') }}/${order.id}/pay`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
            body: JSON.stringify({
                idempotency_key: key,
                tenders: [{payment_method_id: method.value, method_name: method.selectedOptions[0].dataset.name, amount: order.total, idempotency_key: key}]
            })
        });
        const json = await res.json();
        if (!json.success) { alert(json.message || 'Payment failed'); return; }
        if (json.receipt_url) window.open(json.receipt_url, '_blank');
        order = null;
        render();
    });

    render();
})();
</script>
@endsection
