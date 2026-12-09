@php
    $kpis = $kpis ?? [];
@endphp
<div class="lz-stat-row">
    <div class="lz-stat-card">
        <span class="lz-stat-label">{{ __('field.total_products') }}</span>
        <span class="lz-stat-value">{{ number_format((int) ($kpis['total_products'] ?? 0)) }}</span>
    </div>
    <div class="lz-stat-card is-mint">
        <span class="lz-stat-label">{{ __('field.estimated_stock_value') }}</span>
        <span class="lz-stat-value">{{ number_format((float) ($kpis['estimated_stock_value'] ?? 0), 2) }} {{ get_currency() }}</span>
        @if (!empty($kpis['missing_cost_products']))
            <small class="text-danger d-block mt-1">
                {{ __('field.missing_supply_price_warning', [
                    'products' => $kpis['missing_cost_products'],
                    'units' => $kpis['missing_cost_units'],
                ]) }}
            </small>
        @endif
    </div>
    <div class="lz-stat-card is-gold">
        <span class="lz-stat-label">{{ __('field.main_stock_reorder_alerts') }}</span>
        <span class="lz-stat-value">{{ number_format((int) ($kpis['reorder_alerts'] ?? 0)) }}</span>
    </div>
    <div class="lz-stat-card is-cream">
        <span class="lz-stat-label">{{ __('field.awaiting_stock_posting') }}</span>
        <span class="lz-stat-value">{{ number_format((int) ($kpis['awaiting_stock_posting'] ?? 0)) }}</span>
    </div>
</div>
