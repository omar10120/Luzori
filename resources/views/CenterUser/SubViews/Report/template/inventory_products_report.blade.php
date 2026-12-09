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
    .lz-inventory-report .missing-cost {
        color: #c62828;
        font-weight: 700;
    }
</style>

<div class="lz-inventory-report table-responsive">
    @include('CenterUser.SubViews.Report.template.inventory_kpis', ['kpis' => $kpis])

    <table class="table table-bordered">
        <thead>
            <tr>
                <th>{{ __('locale.products') }}</th>
                <th>{{ __('field.barcode') }}</th>
                <th>SKU</th>
                <th>{{ __('field.brand') }}</th>
                <th>{{ __('field.category') }}</th>
                <th>{{ __('field.measure') }}</th>
                <th>{{ __('field.supply_price') }}</th>
                <th>{{ __('field.main_stock') }}</th>
                <th>{{ __('field.reserved_quantity') }}</th>
                <th>{{ __('field.available_quantity') }}</th>
                <th>{{ __('field.branch_stock') }}</th>
                <th>{{ __('field.net_sold') }}</th>
                <th>{{ __('field.total_ordered') }}</th>
                <th>{{ __('general.actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($products as $product)
                <tr>
                    <td>{{ $product['name'] }}</td>
                    <td>{{ $product['barcode'] ?: '—' }}</td>
                    <td>{{ $product['sku'] ?: '—' }}</td>
                    <td>{{ $product['brand'] ?: '—' }}</td>
                    <td>{{ $product['category'] ?: '—' }}</td>
                    <td>{{ $product['measure'] ?: '—' }}</td>
                    <td class="{{ !empty($product['missing_cost']) ? 'missing-cost' : '' }}">
                        {{ number_format((float) $product['supply_price'], 2) }}
                        @if (!empty($product['missing_cost']))
                            <br><small>{{ __('field.missing_cost') }}</small>
                        @endif
                    </td>
                    <td>{{ $product['main_stock'] }}</td>
                    <td>{{ $product['reserved'] }}</td>
                    <td>{{ $product['main_available'] }}</td>
                    <td>{{ $product['branch_stock'] }}</td>
                    <td>{{ $product['net_sold'] }}</td>
                    <td>{{ $product['total_ordered'] }}</td>
                    <td>
                        <a href="{{ $product['show_url'] }}">{{ __('general.show') }}</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="14" class="text-center">{{ __('general.no_data') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
