@php
    $fontFamily = App::getLocale() == 'ar' ? 'Cairo' : 'Poppins';
@endphp
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&family=Poppins:wght@400;700&display=swap" rel="stylesheet">
<style>
    .lz-inventory-report {
        font-family: '{{ $fontFamily }}', sans-serif !important;
        font-size: 12px;
    }
    .lz-inventory-report .lz-stat-row {
        display: flex;
        flex-wrap: wrap;
        gap: 0.85rem;
        margin-bottom: 1.15rem;
    }
    .lz-inventory-report .lz-stat-card {
        flex: 1 1 180px;
        background: #fff;
        border: 1px solid #efe6d8;
        border-radius: 14px;
        padding: 1rem 1.1rem;
        position: relative;
        overflow: hidden;
    }
    .lz-inventory-report .lz-stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        inset-inline-start: 0;
        width: 4px;
        height: 100%;
        background: #002b26;
    }
    .lz-inventory-report .lz-stat-card.is-gold::before { background: #c5a070; }
    .lz-inventory-report .lz-stat-card.is-mint::before { background: #1a6b5a; }
    .lz-inventory-report .lz-stat-card.is-cream::before { background: #8a6a3d; }
    .lz-inventory-report .lz-stat-label {
        display: block;
        color: #7a8582;
        font-size: 0.82rem;
        font-weight: 600;
        margin-bottom: 0.35rem;
    }
    .lz-inventory-report .lz-stat-value {
        display: block;
        color: #002b26;
        font-size: 1.2rem;
        font-weight: 700;
        margin: 0;
    }
    .lz-inventory-report .table {
        width: 100%;
        border-collapse: collapse;
    }
    .lz-inventory-report .table th,
    .lz-inventory-report .table td {
        border: 1px solid #ddd;
        padding: 6px;
        vertical-align: top;
    }
    .lz-inventory-report .table thead th {
        background: #f7f3ec;
        color: #002b26;
    }
</style>

<div class="lz-inventory-report table-responsive">
    @include('CenterUser.SubViews.Report.template.inventory_kpis', ['kpis' => $kpis])

    <table class="table table-bordered">
        <thead>
            <tr>
                <th>{{ __('field.order_number') }}</th>
                <th>{{ __('field.created_at') }}</th>
                <th>{{ __('field.source_type') }}</th>
                <th>{{ __('field.deliver_from') }}</th>
                <th>{{ __('locale.suppliers') }}</th>
                <th>{{ __('field.destination_branches') }}</th>
                <th>{{ __('field.products_count') }}</th>
                <th>{{ __('field.quantity_per_branch') }}</th>
                <th>{{ __('field.total_branch_allocation') }}</th>
                <th>{{ __('field.received_quantity') }}</th>
                <th>{{ __('field.total_cost') }}</th>
                <th>{{ __('field.expected_at') }}</th>
                <th>{{ __('field.received_at') }}</th>
                <th>{{ __('field.status') }}</th>
                <th>{{ __('field.created_by') }}</th>
                <th>{{ __('general.actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td>{{ $order['order_number'] }}</td>
                    <td>{{ $order['created_at'] ?: '—' }}</td>
                    <td>{{ $order['source_type'] }}</td>
                    <td>{{ $order['deliver_from'] ?: '—' }}</td>
                    <td>{{ $order['supplier'] ?: '—' }}</td>
                    <td>{{ !empty($order['destinations']) ? implode(', ', $order['destinations']) : '—' }}</td>
                    <td>{{ $order['products_count'] }}</td>
                    <td>{{ number_format((float) $order['quantity_per_branch'], 2) }}</td>
                    <td>{{ number_format((float) $order['total_branch_allocation'], 2) }}</td>
                    <td>{{ number_format((float) $order['received_quantity'], 2) }}</td>
                    <td>{{ number_format((float) $order['total_cost'], 2) }} {{ get_currency() }}</td>
                    <td>{{ $order['expected_at'] ?: '—' }}</td>
                    <td>{{ $order['received_at'] ?: '—' }}</td>
                    <td>{{ $order['status'] }}</td>
                    <td>{{ $order['created_by'] ?: '—' }}</td>
                    <td>
                        <a href="{{ $order['show_url'] }}">{{ __('general.show') }}</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="16" class="text-center">{{ __('general.no_data') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
