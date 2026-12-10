@extends('layouts/layoutMaster')

@section('title', $title)

@section('vendor-style')
    @vite('resources/assets/vendor/libs/select2/select2.scss')
@endsection

@section('content')
@php
    $isEdit = !empty($issue);
    $canMainStock = $canMainStock ?? false;
    $canPost = $canPost ?? false;
    $defaultSource = $isEdit
        ? $issue->source_type
        : (($canMainStock && (int) get_user_role() === 1) ? 'main_stock' : 'branch');
@endphp
    <div class="luzori-page">
        @include('CenterUser.Components.breadcrumbs', [
            'menu' => $menu,
            'menu_link' => $menu_link,
            'title' => $title,
        ])

        <div class="lz-page-toolbar">
            <div class="lz-page-title-wrap">
                <div class="lz-page-icon"><i class="ti ti-package-off"></i></div>
                <div>
                    <h1 class="lz-page-title">{{ $title }}</h1>
                    <p class="lz-flow-hint mb-0">{{ __('field.stock_issue_form_hint') }}</p>
                </div>
            </div>
            <div class="lz-page-actions">
                <a href="{{ route('center_user.stockissues.index') }}" class="btn btn-luzori-beige">{{ __('general.close') }}</a>
                <button type="button" class="btn btn-luzori-beige" id="btnSaveDraft">
                    <i class="ti ti-device-floppy me-1"></i>{{ __('field.save_draft') }}
                </button>
                @if ($canPost)
                    <button type="button" class="btn btn-luzori-primary" id="btnSavePost">
                        <i class="ti ti-check me-1"></i>{{ __('field.save_and_post') }}
                    </button>
                @endif
            </div>
        </div>

        <div class="card lz-form-card">
            <div class="card-body">
                <div id="alertError" class="alert alert-danger d-none" role="alert">
                    <ul id="listError" class="mb-0"></ul>
                </div>

                <input type="hidden" id="issue_id" value="{{ $issue->id ?? '' }}">

                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label class="lz-field-label">{{ __('field.issue_type') }} <span class="text-danger">*</span></label>
                        <select id="issue_type" class="form-control select2" required>
                            <option value="damaged" @selected(($issue->issue_type ?? 'damaged') === 'damaged')>{{ __('field.stock_issue_damaged') }}</option>
                            <option value="consumption" @selected(($issue->issue_type ?? '') === 'consumption')>{{ __('field.stock_issue_consumption') }}</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="lz-field-label">{{ __('field.source_location') }} <span class="text-danger">*</span></label>
                        <select id="source_type" class="form-control select2" required @disabled((int) get_user_role() !== 1)>
                            @if ($canMainStock)
                                <option value="main_stock" @selected($defaultSource === 'main_stock')>{{ __('field.main_stock') }}</option>
                            @endif
                            <option value="branch" @selected($defaultSource === 'branch')>{{ __('field.branch') }}</option>
                        </select>
                        @if ((int) get_user_role() !== 1)
                            <input type="hidden" id="source_type_locked" value="branch">
                        @endif
                    </div>
                    <div class="col-md-3" id="branch-field">
                        <label class="lz-field-label">{{ __('field.branch') }} <span class="text-danger">*</span></label>
                        <select id="branch_id" class="form-control select2">
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected((int) ($issue->branch_id ?? ($branches->first()->id ?? 0)) === (int) $branch->id)>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="lz-field-label">{{ __('field.issue_date') }} <span class="text-danger">*</span></label>
                        <input type="date" id="issue_date" class="form-control"
                               value="{{ optional($issue->issue_date ?? now())->format('Y-m-d') }}">
                    </div>
                    <div class="col-md-4" id="worker-field">
                        <label class="lz-field-label">{{ __('field.employee') }} <span class="text-danger consumption-required">*</span></label>
                        <select id="worker_id" class="form-control select2">
                            <option value="">{{ __('field.select_employee') }}</option>
                            @foreach ($workers as $worker)
                                <option value="{{ $worker->id }}" @selected((int) ($issue->worker_id ?? 0) === (int) $worker->id)>
                                    {{ $worker->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="lz-field-label">{{ __('field.notes') }}</label>
                        <input type="text" id="notes" class="form-control" value="{{ $issue->notes ?? '' }}">
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="lz-section-title mb-0">{{ __('locale.products') }}</h5>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="btnOpenProducts">
                        <i class="ti ti-plus me-1"></i>{{ __('general.add') }} {{ __('locale.products') }}
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>{{ __('locale.products') }}</th>
                                <th>{{ __('field.available_quantity') }}</th>
                                <th>{{ __('field.quantity') }}</th>
                                <th>{{ __('field.measure') }}</th>
                                <th>{{ __('field.estimated_cost') }}</th>
                                <th class="reason-column">{{ __('field.reason') }}</th>
                                <th>{{ __('general.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody id="issue-items-body">
                            <tr id="empty-items-row">
                                <td colspan="7" class="text-center text-muted py-4">{{ __('field.no_products_selected') }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4" class="text-end fw-bold">{{ __('field.estimated_cost') }}</td>
                                <td class="fw-bold" id="issue-total-cost">0.00 {{ get_currency() }}</td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addProductsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('locale.products') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="text" id="product-search" class="form-control mb-3" placeholder="{{ __('field.search_by_product_name_or_barcode') }}">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th><input type="checkbox" id="check-all-products"></th>
                                    <th>{{ __('locale.products') }}</th>
                                    <th>{{ __('field.available_quantity') }}</th>
                                    <th>{{ __('field.estimated_cost') }}</th>
                                </tr>
                            </thead>
                            <tbody id="picker-products-body">
                                <tr><td colspan="4" class="text-center text-muted">{{ __('field.no_data_found') }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-luzori-beige" data-bs-dismiss="modal">{{ __('general.close') }}</button>
                    <button type="button" class="btn btn-luzori-primary" id="btnAddSelectedProducts">{{ __('general.add') }}</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('vendor-script')
    @vite('resources/assets/vendor/libs/select2/select2.js')
@endsection

@section('page-script')
@php
    $existingItemsPayload = ($issue?->items ?? collect())->map(fn ($item) => [
        'id' => $item->product_id,
        'name' => $item->product?->name,
        'barcode' => $item->product?->barcode,
        'sku' => $item->product?->primarySku?->sku,
        'quantity' => (int) $item->quantity,
        'available_quantity' => 0,
        'unit' => $item->unit,
        'unit_cost' => (float) $item->unit_cost,
        'reason' => $item->reason,
    ])->values();
@endphp
<script>
$(function () {
    const currency = @json(get_currency());
    const productsUrl = @json(route('center_user.stockissues.products'));
    const saveUrl = @json($requestUrl);
    const existingItems = @json($existingItemsPayload);

    let selectedItems = {};
    let pickerProducts = [];
    let searchTimer = null;

    existingItems.forEach(function (item) {
        selectedItems[item.id] = item;
    });

    $('.select2').select2({ width: '100%' });

    function escapeHtml(value) {
        return $('<div>').text(value ?? '').html();
    }
    function formatMoney(amount) {
        return Number(amount || 0).toFixed(2) + ' ' + currency;
    }
    function sourceType() {
        return $('#source_type_locked').length ? 'branch' : $('#source_type').val();
    }
    function issueType() {
        return $('#issue_type').val();
    }

    function syncTypeFields() {
        const isConsumption = issueType() === 'consumption';
        const isMain = sourceType() === 'main_stock';
        $('#worker-field').toggleClass('d-none', false);
        $('.consumption-required').toggleClass('d-none', !isConsumption);
        $('#branch-field').toggleClass('d-none', isMain);
        $('.reason-column').toggleClass('d-none', isConsumption);
        $('.item-reason').closest('td').toggleClass('d-none', isConsumption);
        syncAddProductsBtn();
    }

    function syncAddProductsBtn() {
        const ready = sourceType() === 'main_stock' || !!$('#branch_id').val();
        $('#btnOpenProducts').prop('disabled', !ready);
    }

    function recalcTotals() {
        let total = 0;
        Object.values(selectedItems).forEach(function (item) {
            total += Number(item.quantity || 0) * Number(item.unit_cost || 0);
        });
        $('#issue-total-cost').text(formatMoney(total));
    }

    function renderItems() {
        const $body = $('#issue-items-body');
        const items = Object.values(selectedItems);
        const isConsumption = issueType() === 'consumption';
        if (!items.length) {
            $body.html(`<tr id="empty-items-row"><td colspan="7" class="text-center text-muted py-4">{{ __('field.no_products_selected') }}</td></tr>`);
            recalcTotals();
            return;
        }

        $body.html(items.map(function (item) {
            const lineTotal = Number(item.quantity || 0) * Number(item.unit_cost || 0);
            return `
                <tr data-product-id="${item.id}">
                    <td>
                        <div class="fw-semibold">${escapeHtml(item.name)}</div>
                        <small class="text-muted">
                            ${item.sku ? 'SKU: ' + escapeHtml(item.sku) : ''}
                            ${item.barcode ? (item.sku ? ' · ' : '') + escapeHtml(item.barcode) : ''}
                        </small>
                    </td>
                    <td>${Number(item.available_quantity || 0)}</td>
                    <td>
                        <input type="number" min="1" step="1" class="form-control form-control-sm item-qty" value="${item.quantity}">
                    </td>
                    <td>${escapeHtml(item.unit || '—')}</td>
                    <td>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">${escapeHtml(currency)}</span>
                            <input type="number" min="0" step="0.01" class="form-control item-unit-cost" value="${item.unit_cost}">
                        </div>
                        <small class="text-muted">${formatMoney(lineTotal)}</small>
                    </td>
                    <td class="${isConsumption ? 'd-none' : ''}">
                        <input type="text" class="form-control form-control-sm item-reason" value="${escapeHtml(item.reason || '')}">
                    </td>
                    <td>
                        <button type="button" class="btn btn-sm btn-outline-danger btn-remove-item"><i class="ti ti-trash"></i></button>
                    </td>
                </tr>
            `;
        }).join(''));
        recalcTotals();
    }

    function loadPickerProducts() {
        const $body = $('#picker-products-body');
        $body.html(`<tr><td colspan="4" class="text-center text-muted py-3">...</td></tr>`);
        $.getJSON(productsUrl, {
            source_type: sourceType(),
            branch_id: $('#branch_id').val(),
            q: $('#product-search').val()
        }).done(function (res) {
            pickerProducts = res.data || [];
            if (!pickerProducts.length) {
                $body.html(`<tr><td colspan="4" class="text-center text-muted">{{ __('field.no_data_found') }}</td></tr>`);
                return;
            }
            $body.html(pickerProducts.map(function (p) {
                const checked = selectedItems[p.id] ? 'checked' : '';
                return `
                    <tr>
                        <td><input type="checkbox" class="picker-check" value="${p.id}" ${checked}></td>
                        <td>
                            <div class="fw-semibold">${escapeHtml(p.name)}</div>
                            <small class="text-muted">${escapeHtml(p.barcode || '-')}</small>
                        </td>
                        <td>${Number(p.available_quantity || 0)} ${escapeHtml(p.measure_unit || '')}</td>
                        <td>${formatMoney(p.supply_price)}</td>
                    </tr>
                `;
            }).join(''));
        });
    }

    function saveIssue(postNow) {
        const $btns = $('#btnSaveDraft, #btnSavePost');
        const items = Object.values(selectedItems);
        $('#listError').empty();
        $('#alertError').addClass('d-none');

        if (!items.length) {
            $('#listError').append(`<li>{{ __('field.no_products_selected') }}</li>`);
            $('#alertError').removeClass('d-none');
            return;
        }
        if (issueType() === 'consumption' && !$('#worker_id').val()) {
            $('#listError').append(`<li>{{ __('field.worker_required_for_consumption') }}</li>`);
            $('#alertError').removeClass('d-none');
            return;
        }

        $btns.prop('disabled', true);
        $.ajax({
            url: saveUrl,
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                id: $('#issue_id').val() || null,
                issue_type: issueType(),
                source_type: sourceType(),
                branch_id: sourceType() === 'branch' ? $('#branch_id').val() : null,
                issue_date: $('#issue_date').val(),
                worker_id: $('#worker_id').val() || null,
                notes: $('#notes').val(),
                post_now: postNow ? 1 : 0,
                items: items.map(function (item) {
                    return {
                        product_id: item.id,
                        quantity: item.quantity,
                        unit_cost: item.unit_cost,
                        reason: item.reason || null,
                    };
                }),
            },
            success: function (response) {
                if (response.data && response.data.redirect_url) {
                    window.location.href = response.data.redirect_url;
                    return;
                }
                window.location.href = '{{ route('center_user.stockissues.index') }}';
            },
            error: function (xhr) {
                const payload = xhr.responseJSON || {};
                const messages = [];
                if (payload.errors) {
                    Object.values(payload.errors).forEach(function (arr) {
                        (Array.isArray(arr) ? arr : [arr]).forEach(function (msg) { messages.push(msg); });
                    });
                } else if (payload.message) {
                    messages.push(payload.message);
                } else {
                    messages.push('{{ __('admin.an_error_occurred') }}');
                }
                messages.forEach(function (msg) { $('#listError').append($('<li>').text(msg)); });
                $('#alertError').removeClass('d-none');
                $btns.prop('disabled', false);
            }
        });
    }

    $('#issue_type, #source_type, #branch_id').on('change', function () {
        selectedItems = {};
        renderItems();
        syncTypeFields();
    });

    $('#btnOpenProducts').on('click', function () {
        $('#product-search').val('');
        $('#check-all-products').prop('checked', false);
        loadPickerProducts();
        $('#addProductsModal').modal('show');
    });
    $('#product-search').on('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(loadPickerProducts, 300);
    });
    $('#check-all-products').on('change', function () {
        $('.picker-check').prop('checked', $(this).is(':checked'));
    });
    $('#btnAddSelectedProducts').on('click', function () {
        $('.picker-check:checked').each(function () {
            const id = Number($(this).val());
            const product = pickerProducts.find(p => Number(p.id) === id);
            if (!product) return;
            if (!selectedItems[id]) {
                selectedItems[id] = {
                    id: product.id,
                    name: product.name,
                    barcode: product.barcode,
                    sku: product.sku,
                    quantity: 1,
                    available_quantity: Number(product.available_quantity || 0),
                    unit: product.measure_unit || '',
                    unit_cost: Number(product.supply_price || 0),
                    reason: '',
                };
            }
        });
        renderItems();
        $('#addProductsModal').modal('hide');
    });

    $(document).on('input', '.item-qty, .item-unit-cost, .item-reason', function () {
        const $row = $(this).closest('tr');
        const id = Number($row.data('product-id'));
        if (!selectedItems[id]) return;
        selectedItems[id].quantity = Number($row.find('.item-qty').val() || 0);
        selectedItems[id].unit_cost = Number($row.find('.item-unit-cost').val() || 0);
        selectedItems[id].reason = $row.find('.item-reason').val() || '';
        recalcTotals();
    });
    $(document).on('click', '.btn-remove-item', function () {
        const id = Number($(this).closest('tr').data('product-id'));
        delete selectedItems[id];
        renderItems();
    });

    $('#btnSaveDraft').on('click', function () { saveIssue(false); });
    $('#btnSavePost').on('click', function () { saveIssue(true); });

    syncTypeFields();
    renderItems();
});
</script>
@endsection