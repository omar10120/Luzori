<style>
@import url('https://fonts.googleapis.com/css2?family=Cairo:wght@200..1000&family=Montserrat:ital,wght@0,100..900;1,100..900&family=Tajawal:wght@200;300;400;500;700;800;900&display=swap');

:root {
    --app-font: 'Cairo', sans-serif;
}

html, body, table, th, td, tr, button, input, select, textarea, label, div, span, a, li, p, h1, h2, h3, h4, h5, h6, .dataTables_wrapper {
    font-family: var(--app-font) !important;
}
</style>
@extends('layouts/layoutMaster')

@section('title', $title)

@section('vendor-style')
    @vite('resources/assets/vendor/libs/select2/select2.scss')
@endsection

@section('content')
    <div class="container">
        @include('CenterUser.Components.breadcrumbs')

        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h2>{{ $title }}</h2>
                    </div>
                    <div class="card-body">
                        <!-- Selected Customer Display -->
                        @if($selectedCustomer)
                            <div class="alert alert-info mb-3">
                                <div class="d-flex align-items-center">
                                    <div class="avatar avatar-md me-3">
                                        <img src="{{ $selectedCustomer->image ?? asset('assets/img/avatars/1.png') }}" 
                                             alt="{{ $selectedCustomer->name }}" 
                                             class="rounded-circle" 
                                             style="width: 40px; height: 40px; object-fit: cover;">
                                    </div>
                                    <div>
                                        <strong>{{ __('field.customer') }}:</strong> {{ $selectedCustomer->name }}<br>
                                        <small class="text-muted">{{ $selectedCustomer->email ?? $selectedCustomer->full_phone }}</small>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="alert alert-warning mb-3">
                                <i class="ti ti-user-off me-1"></i>
                                {{ __('field.no_customer_selected') }} - {{ __('field.optional_for_walk_ins') }}
                            </div>
                        @endif

                        <form id="paymentForm">
                            @csrf
                            
                            <!-- Employees from Bookings -->
                            @if(!empty($cartEmployees) && count($cartEmployees) > 0)
                                <div class="row mb-3">
                                    <div class="col-md-12">
                                        <label class="form-label">{{ __('field.employee') }} ({{ __('locale.bookings') }})</label>
                                        <div class="alert alert-info mb-0">
                                            <div class="d-flex flex-wrap gap-2">
                                                @foreach($cartEmployees as $employee)
                                                    <span class="badge bg-label-primary">
                                                        {{ $employee }}
                                                        @php
                                                            $empWorker = $workers->where('name', $employee)->first();
                                                        @endphp
                                                        @if($empWorker && $empWorker->is_center_user)
                                                            ({{ $centerUser->name ?? '' }} - reception)
                                                        @endif
                                                    </span>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                           <!-- Multiple Tips (one per worker) -->
                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <label class="form-label d-flex justify-content-between align-items-center">
                                        <span>{{ __('field.tips') ?? 'Tips' }}</span>
                                        <button type="button" class="btn btn-sm btn-outline-primary" id="add-tip-row-btn">
                                            <i class="ti ti-plus me-1"></i> {{ __('field.add') ?? 'Add' }}
                                        </button>
                                    </label>
                                    <div id="tips-repeater">
                                        <!-- Default empty row -->
                                        <div class="tip-row row g-2 mb-2 align-items-center" data-tip-row>
                                            <div class="col-md-6">
                                                <select class="select2 form-control tip-worker-select w-100" name="tips[0][worker_id]">
                                                    <option value="">{{ __('field.Choose Worker') }}</option>
                                                    @foreach ($workers as $worker)
                                                        <option value="{{ $worker->id }}">
                                                            {{ $worker->name }} - {{ $worker->phone }}
                                                            {{ $worker->is_center_user ? '(' . ($centerUser->name ?? '') . ' - reception)' : '' }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="d-flex gap-2">
                                                    <input type="number" class="form-control tip-amount-input" name="tips[0][tip]"
                                                        placeholder="{{ __('field.tip') }}" step="0.01" min="0" max="200">
                                                    <button type="button" class="btn btn-outline-danger remove-tip-row-btn" style="display:none;">
                                                        <i class="ti ti-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-danger mt-1" id="tips-error" style="display:none;"></div>
                                </div>
                            </div>

                        </form>
                    </div>
                </div>
            </div>

            <!-- Cart Summary -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h5>{{ __('field.order_summary') }}</h5>
                    </div>
                    <div class="card-body">
                        <div id="cart-summary">
                            @foreach($cart['items'] as $item)
                                @php
                                    $itemName = $item['name'] ?? __('field.item');
                                    if($item['type'] === 'user_wallet') {
                                        $itemName = __('field.coupon');
                                    }
                                    if($item['type'] === 'service' && !empty($item['services']) && is_array($item['services'])) {
                                        $svcCount = count($item['services']);
                                        $itemName = $svcCount === 1 ? ($item['services'][0]['name'] ?? __('locale.bookings')) : (__('locale.bookings') . ' (' . $svcCount . ' ' . __('locale.services') . ')');
                                    }

                                    $displayPrice = 0;
                                    $originalPriceTotal = 0;

                                    if($item['type'] === 'user_wallet') {
                                        $displayPrice = $item['invoiced_amount'] ?? ($item['amount'] ?? 0);
                                        $originalPriceTotal = $displayPrice;
                                    } elseif($item['type'] === 'service' && !empty($item['services']) && is_array($item['services'])) {
                                        foreach ($item['services'] as $svc) {
                                            $displayPrice += (float)($svc['price'] ?? 0);
                                            $originalPriceTotal += (float)($svc['original_price'] ?? $svc['price'] ?? 0);
                                        }
                                        if (!empty($item['packages']) && is_array($item['packages'])) {
                                            foreach ($item['packages'] as $pkg) {
                                                $displayPrice += (float)($pkg['price'] ?? 0);
                                                $originalPriceTotal += (float)($pkg['price'] ?? 0);
                                            }
                                        }
                                    } else {
                                        $price = $item['price'] ?? 0;
                                        $quantity = $item['quantity'] ?? 1;
                                        $displayPrice = $price * $quantity;
                                        $originalPriceTotal = ($item['original_price'] ?? $price) * $quantity;
                                    }
                                @endphp
                                <div class="mb-2 pb-2 border-bottom">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-semibold">{{ $itemName }}</span>
                                        <div>
                                            @if($originalPriceTotal > $displayPrice)
                                                <small class="text-muted text-decoration-line-through me-1">{{ number_format($originalPriceTotal, 2) }}</small>
                                            @endif
                                            <strong class="text-primary">{{ number_format($displayPrice, 2) }} {{ get_currency() }}</strong>
                                        </div>
                                    </div>
                                    @if($item['type'] === 'service')
                                        @if(!empty($item['packages']) && is_array($item['packages']))
                                            @foreach($item['packages'] as $pkg)
                                                <div class="d-flex justify-content-between align-items-center mt-1">
                                                    <small class="text-success">
                                                        <i class="ti ti-package me-1"></i> {{ $pkg['name'] ?? '' }} ({{ __('general.new_purchase')}})
                                                    </small>
                                                    <small class="text-success">{{ number_format((float)($pkg['price'] ?? 0), 2) }} {{ get_currency() }}</small>
                                                </div>
                                            @endforeach
                                        @endif
                                        @if(!empty($item['services']) && is_array($item['services']))
                                            @foreach($item['services'] as $svc)
                                                <div class="d-flex justify-content-between align-items-center mt-1">
                                                    <small class="text-muted">
                                                        {{ $svc['name'] ?? '' }} • {{ $svc['date'] ?? '' }} {{ $svc['from_time'] ?? '' }} - {{ $svc['to_time'] ?? '' }}
                                                    </small>
                                                    <small class="text-muted">
                                                        @if(isset($svc['original_price']) && (float)$svc['original_price'] > (float)$svc['price'])
                                                            <span class="text-decoration-line-through me-1">{{ number_format((float)$svc['original_price'], 2) }}</span>
                                                        @endif
                                                        <span>{{ number_format((float)$svc['price'], 2) }} {{ get_currency() }}</span>
                                                    </small>
                                                </div>
                                            @endforeach
                                        @else
                                            <small class="text-muted">
                                                {{ $item['date'] ?? '' }} • {{ $item['from_time'] ?? '' }} - {{ $item['to_time'] ?? '' }}
                                            </small>
                                        @endif
                                    @elseif($item['type'] === 'product')
                                        <small class="text-muted">
                                            {{ __('field.quantity') }}: {{ $item['quantity'] }}
                                        </small>
                                    @elseif($item['type'] === 'user_wallet')
                                        <small class="text-muted">
                                            {{ __('field.code') }}: {{ $item['code'] ?? '' }}<br>
                                            {{ __('field.amount') }}: {{ $item['amount'] ?? 0 }} {{ get_currency() }}<br>
                                            {{ __('field.invoiced_amount') }}: {{ $item['invoiced_amount'] ?? ($item['amount'] ?? 0) }} {{ get_currency() }}
                                            @if(isset($item['wallet_type']))
                                                <br>{{ __('field.type') }}: {{ $item['wallet_type'] }}
                                            @endif
                                            @if(isset($item['worker_name']))
                                                <br>{{ __('field.worker') }}: {{ $item['worker_name'] }}
                                            @endif
                                        </small>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <hr>

                        @php
                            $subtotal = 0;
                            if (!empty($cart['items']) && is_array($cart['items'])) {
                            foreach($cart['items'] as $item) {
                                    if (!is_array($item) || empty($item)) {
                                        continue;
                                    }
                                    if(isset($item['type']) && $item['type'] === 'user_wallet') {
                                        $amount = isset($item['invoiced_amount'])
                                            ? (float)$item['invoiced_amount']
                                            : (isset($item['amount']) ? (float)$item['amount'] : 0);
                                        $subtotal += $amount;
                                    } elseif(isset($item['type']) && $item['type'] === 'service' && !empty($item['services']) && is_array($item['services'])) {
                                        foreach ($item['services'] as $svc) {
                                            $subtotal += (float)($svc['price'] ?? 0);
                                        }
                                        if (!empty($item['packages']) && is_array($item['packages'])) {
                                            foreach ($item['packages'] as $pkg) {
                                                $subtotal += (float)($pkg['price'] ?? 0);
                                            }
                                        }
                                    } else {
                                        $price = isset($item['price']) ? (float)$item['price'] : 0;
                                        $quantity = isset($item['quantity']) ? (int)$item['quantity'] : 1;
                                        $subtotal += $price * $quantity;
                                    }
                                }
                            }
                            $vatSplit = \App\Models\Sale::splitInclusiveVat($subtotal);
                            $netSubtotal = $vatSplit['subtotal'];
                            $vat = $vatSplit['vat'];
                            $total = $vatSplit['inclusive']; // Tip will be added via JS
                        @endphp
                        <div class="d-flex justify-content-between mb-2">
                            <span>{{ __('field.subtotal') }}:</span>
                            <strong id="summary-subtotal">{{ number_format($netSubtotal, 2) }} {{ get_currency() }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>{{ __('field.vat') }} (5%):</span>
                            <strong id="summary-tax">{{ number_format($vat, 2) }} {{ get_currency() }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>{{ __('field.tip') }}:</span>
                            <strong id="summary-tip">0.00 {{ get_currency() }}</strong>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="fs-5">{{ __('field.total') }}:</span>
                            <strong id="summary-total" class="fs-5 text-primary">
                                {{ number_format($total, 2) }} {{ get_currency() }}
                            </strong>
                        </div>

                        <button type="button" class="btn btn-success w-100" id="processPaymentBtn">
                            <i class="ti ti-check me-1"></i>
                            {{ __('field.complete_payment') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('vendor-script')
    @vite('resources/assets/vendor/libs/select2/select2.js')
@endsection

@section('page-script')
    @vite('resources/assets/js/forms-selects.js')

    <script>
        $(document).ready(function() {
            let tipRowIndex = 1;
            const baseTotal = {{ number_format($total, 2, '.', '') }};

            // Initialize Select2 on the first row
            $('.tip-worker-select').select2({ width: '100%' });

            // Calculate totals based on all tip inputs
            function calculateTotals() {
                let tip = 0;
                $('.tip-amount-input').each(function() {
                    tip += parseFloat($(this).val()) || 0;
                });
                
                const newTotal = baseTotal + tip;
                $('#summary-tip').text(tip.toFixed(2) + ' {{ get_currency() }}');
                $('#summary-total').text(newTotal.toFixed(2) + ' {{ get_currency() }}');
            }

            // Update totals when any tip input changes
            $(document).on('input', '.tip-amount-input', calculateTotals);

            // Add new tip row
            $('#add-tip-row-btn').on('click', function() {
                const html = `
                    <div class="tip-row row g-2 mb-2 align-items-center" data-tip-row>
                        <div class="col-md-6">
                            <select class="select2 form-control tip-worker-select w-100" name="tips[${tipRowIndex}][worker_id]">
                                <option value="">{{ __('field.Choose Worker') }}</option>
                                @foreach ($workers as $worker)
                                    <option value="{{ $worker->id }}">
                                        {{ $worker->name }} - {{ $worker->phone }}
                                        {{ $worker->is_center_user ? '(' . ($centerUser->name ?? '') . ' - reception)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex gap-2">
                                <input type="number" class="form-control tip-amount-input" name="tips[${tipRowIndex}][tip]"
                                    placeholder="{{ __('field.tip') }}" step="0.01" min="0" max="200">
                                <button type="button" class="btn btn-outline-danger remove-tip-row-btn">
                                    <i class="ti ti-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>`;
                
                const $row = $(html);
                $('#tips-repeater').append($row);
                $row.find('.tip-worker-select').select2({ width: '100%' });
                
                updateRemoveButtons();
                tipRowIndex++;
            });

            // Remove tip row
            $(document).on('click', '.remove-tip-row-btn', function() {
                $(this).closest('.tip-row').remove();
                updateRemoveButtons();
                calculateTotals(); // recalculate after removal
            });

            function updateRemoveButtons() {
                const rows = $('#tips-repeater .tip-row');
                // Hide remove button if only 1 row left
                rows.find('.remove-tip-row-btn').toggle(rows.length > 1);
            }

            function showPaymentError(msg) {
                if (typeof toastr !== 'undefined') {
                    toastr.error(msg);
                } else {
                    alert(msg);
                }
            }

            // Process Payment — tips are optional; empty / cleared tip rows = tip 0
            $('#processPaymentBtn').on('click', function() {
                const tips = [];
                let hasError = false;

                $('#tips-repeater .tip-row').each(function() {
                    const workerId = $(this).find('.tip-worker-select').val();
                    const rawAmount = $(this).find('.tip-amount-input').val();
                    const amount = parseFloat(rawAmount);
                    const hasAmount = rawAmount !== '' && rawAmount !== null && !isNaN(amount) && amount > 0;

                    // Cleared / zero tip row → skip (allows "delete all tips")
                    if (!hasAmount) {
                        $(this).find('.tip-amount-input').removeClass('is-invalid');
                        return;
                    }

                    // Amount entered but no worker
                    if (!workerId) {
                        hasError = true;
                        $(this).find('.tip-worker-select').next('.select2-container').find('.select2-selection').css('border-color', '#dc3545');
                        return;
                    }

                    tips.push({ worker_id: workerId, tip: amount });
                });

                if (hasError) {
                    $('#tips-error').text('{{ __("field.please_fill_tip_and_worker") ?? "Please select a worker and enter an amount for each tip." }}').show();
                    return;
                }

                // Duplicate worker check
                const workerIds = tips.map(t => t.worker_id);
                if (new Set(workerIds).size !== workerIds.length) {
                    showPaymentError('{{ __("field.duplicate_worker_tip") ?? "You cannot add two tips for the same worker." }}');
                    return;
                }

                $('#tips-error').hide();

                const $btn = $(this);
                const originalHtml = $btn.html();
                $btn.prop('disabled', true).html('<i class="ti ti-loader-2 me-1"></i>{{ __('admin.sending') }}');

                $.ajax({
                    url: '{{ route("center_user.sales.process-payment") }}',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        tips: tips
                    },
                    success: function(response) {
                        if (response.message === 'redirect_to_home') {
                            const result = response.data || {};
                            const redirectUrl = result.redirect_url || '{{ route("center_user.sales.index") }}';
                            if (result.print_url) {
                                const printWin = window.open(result.print_url, '_blank');
                                if (!printWin) {
                                    const printFrame = document.createElement('iframe');
                                    printFrame.style.position = 'fixed';
                                    printFrame.style.width = '0';
                                    printFrame.style.height = '0';
                                    printFrame.style.border = '0';
                                    printFrame.src = result.print_url;
                                    document.body.appendChild(printFrame);
                                    setTimeout(function () { printFrame.remove(); }, 15000);
                                }
                                setTimeout(function () { window.location.href = redirectUrl; }, 800);
                            } else {
                                window.location.href = redirectUrl;
                            }
                            return;
                        }
                        showPaymentError(response.message || '{{ __('admin.an_error_occurred') }}');
                        $btn.prop('disabled', false).html(originalHtml);
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON?.message
                            || (xhr.responseJSON?.errors ? Object.values(xhr.responseJSON.errors).flat().join(' ') : null)
                            || '{{ __('admin.an_error_occurred') }}';
                        showPaymentError(msg);
                        $btn.prop('disabled', false).html(originalHtml);
                    }
                });
            });
        });
    </script>
@endsection