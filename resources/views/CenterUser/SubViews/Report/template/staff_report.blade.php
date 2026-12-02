@php
    $fontFamily = App::getLocale() == 'ar' ? 'Cairo' : 'Poppins';
@endphp
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&family=Poppins:wght@400;700&display=swap" rel="stylesheet">
<style>
    .daily-report-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 10px;
        font-family: '{{ $fontFamily }}', sans-serif !important;
    }

    .daily-report-table td,
    .daily-report-table th {
        vertical-align: middle;
    }

    .daily-report-table strong {
        font-weight: 700 !important; 
        font-size: 12px;
    }

    .table-responsive {
        font-size: 12px;
        overflow-x: auto;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* ── Sticky Top Row (Headers) ── */
    .table-responsive table thead th {
        position: sticky;
        top: 0;
        background-color: #f8f9fa; 
        z-index: 2;
        box-shadow: 0 2px 2px -1px rgba(0, 0, 0, 0.15);
    }

    /* ── Sticky Left Column (Dates in body) ── */
    .table-responsive table tbody td:first-child {
        position: sticky;
        left: 0;
        background-color: #ffffff;
        z-index: 3;
        box-shadow: 2px 0 5px -2px rgba(0, 0, 0, 0.15);
    }

    /* ── Sticky Left Column (Dates in footer) ── */
    .table-responsive table tfoot td:first-child {
        position: sticky;
        left: 0;
        background-color: #444 !important; 
        z-index: 3;
        box-shadow: 2px 0 5px -2px rgba(0, 0, 0, 0.15);
    }

    /* =========================================
       PDF / PRINT SPECIFIC OVERRIDES
       ========================================= */
    @media print {
        .table-responsive table thead th,
        .table-responsive table tbody td:first-child,
        .table-responsive table tfoot td:first-child {
            position: static !important;
            box-shadow: none !important;
        }

        .table-responsive {
            overflow: visible !important;
        }

        .daily-report-table {
            font-size: 8px !important;
        }
        
        .daily-report-table td, 
        .daily-report-table th {
            padding: 1px 2px !important;
        }

        .daily-report-table strong {
            font-size: 9px !important;
        }

        tr {
            page-break-inside: avoid !important;
        }
    }
</style>
<br>

<div class="table-responsive">
    <!-- FIRST TABLE -->
    <table class="table table-bordered daily-report-table">
        <thead>
            <tr>
                <th style="width: 50px">{{ __('field.date') }}</th>
                @foreach ($firstusers as $index => $value)
                    <th>{{ $value->name }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @if (!empty($result))
                @foreach ($result['price'] as $date => $payments)
                    @php
                        $total = 0;
                        $total_prices = 0;
                        $total_tips = 0;
                    @endphp
                    <tr>
                        <td>{{ date('d-M-Y', strtotime($date)) }}</td>
                        @foreach ($firstusers as $index => $value)
                            @if (optional($vacationsWorkerIds)[$date])
                                @if (in_array($value->id, $vacationsWorkerIds[$date]))
                                    <td>
                                        <span style="background-color: yellow">OFF</span>
                                    </td>
                                    @continue
                                @endif
                            @endif
                            @php
                                if ($index != 'free') {
                                    $total_prices += $result['price'][$date][$value->id] ?? 0;
                                    $total_tips += $result['tips'][$date][$value->id] ?? 0;
                                    $total += $result['price'][$date][$value->id] ?? 0;
                                }
                                $firstusers_last_total_price[$value->id] = ($firstusers_last_total_price[$value->id] ?? 0) + ($result['price'][$date][$value->id] ?? 0);
                                $firstusers_last_total_tips[$value->id] = ($firstusers_last_total_tips[$value->id] ?? 0) + ($result['tips'][$date][$value->id] ?? 0);
                                $firstusers_last_total[$value->id] = ($firstusers_last_total[$value->id] ?? 0) + ($result['price'][$date][$value->id] ?? 0);
                            @endphp
                            <td>{{ number_format($result['price'][$date][$value->id] ?? 0, 2, '.', '') }}</td>
                        @endforeach
                    </tr>
                @endforeach
            @endif
        </tbody>
        <tfoot>
            <tr>
                <td style="background-color: #444 !important;color: #fff !important;text-align: center"><strong>{{ 'Total prices' }}</strong></td>
                @foreach ($firstusers_last_total_price ?? [] as $index => $value)
                    <td style="background-color: #444 !important;color: #fff !important;text-align: center"><strong>AED {{ number_format($value, 2, '.', '') }}</strong></td>
                @endforeach
            </tr>
            <tr>
                <td style="background-color: #444 !important;color: #fff !important;text-align: center"><strong>{{ __('field.total_prices_5_percent') }}</strong></td>
                @foreach ($firstusers_last_total_price ?? [] as $index => $value)
                    <td style="background-color: #444 !important;color: #fff !important;text-align: center"><strong>{{ round((float) $value * 0.05, 2) }}</strong></td>
                @endforeach
            </tr>
            <tr>
                <td style="background-color: #444 !important;color: #fff !important;text-align: center"><strong>{{ 'Total tips' }}</strong></td>
                @foreach ($firstusers_last_total_tips ?? [] as $index => $value)
                    <td style="background-color: #444 !important;color: #fff !important;text-align: center"><strong>AED {{ number_format($value, 2, '.', '') }}</strong></td>
                @endforeach
            </tr>
            <tr>
                <td style="background-color: #444 !important;color: #fff !important;text-align: center"><strong>{{ __('field.total_tips_7_5_percent') }}</strong></td>
                @foreach ($firstusers_last_total_tips ?? [] as $index => $value)
                    <td style="background-color: #444 !important;color: #fff !important;text-align: center"><strong>{{ round((float) $value * 0.925, 2) }}</strong></td>
                @endforeach
            </tr>
            <tr>
                <td colspan="{{ count($firstusers) + 1 }}" style="background-color: #444 !important;color: #fff !important;text-align: center">
                    @php
                        $footer_total = 0;
                    @endphp
                    @foreach ($firstusers_last_total ?? [] as $index => $value)
                        @php
                            if ($index != 'total_without_free') {
                                $footer_total += $value;
                            }
                        @endphp
                    @endforeach
                    <strong>AED {{ number_format($footer_total, 2, '.', '') }}</strong>
                </td>
            </tr>
        </tfoot>
    </table>
    <br>
    
    <!-- SECOND TABLE -->
    <table class="table table-bordered daily-report-table">
        <thead>
            <tr>
                <th style="width: 50px">{{ 'Date' }}</th>
                @foreach ($secondusers as $index => $value)
                    <th>{{ $value->name }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @if (!empty($result))
                @foreach ($result['price'] as $date => $payments)
                    @php
                        $total = 0;
                        $total_prices = 0;
                        $total_tips = 0;
                    @endphp
                    <tr>
                        <td>{{ date('d-M-Y', strtotime($date)) }}</td>
                        @foreach ($secondusers as $index => $value)
                            @if (optional($vacationsWorkerIds)[$date])
                                @if (in_array($value->id, $vacationsWorkerIds[$date]))
                                    <td>
                                        <span style="background-color: yellow">OFF</span>
                                    </td>
                                    @continue
                                @endif
                            @endif
                            @php
                                if ($index != 'free') {
                                    $total += $result['price'][$date][$value->id] ?? 0;
                                    $total_prices += $result['price'][$date][$value->id] ?? 0;
                                    $total_tips += $result['tips'][$date][$value->id] ?? 0;
                                }
                                $secondusers_last_total[$value->id] = ($secondusers_last_total[$value->id] ?? 0) + ($result['price'][$date][$value->id] ?? 0);
                                $secondusers_last_total_tips[$value->id] = ($secondusers_last_total_tips[$value->id] ?? 0) + ($result['tips'][$date][$value->id] ?? 0);
                                $secondusers_last_total_price[$value->id] = ($secondusers_last_total_price[$value->id] ?? 0) + ($result['price'][$date][$value->id] ?? 0);
                            @endphp
                            <td>{{ number_format($result['price'][$date][$value->id] ?? 0, 2, '.', '') }}</td>
                        @endforeach
                    </tr>
                @endforeach
            @endif
        </tbody>
        <tfoot>
            <tr>
                <td style="background-color: #444 !important;color: #fff !important;text-align: center"><strong>{{ 'Total Prices' }}</strong></td>
                @foreach ($secondusers_last_total_price ?? [] as $index => $value)
                    <td style="background-color: #444 !important;color: #fff !important;text-align: center"><strong>AED {{ number_format($value, 2, '.', '') }}</strong></td>
                @endforeach
            </tr>
            <tr>
                <td style="background-color: #444 !important;color: #fff !important;text-align: center"><strong>{{ __('field.total_prices_5_percent') }}</strong></td>
                @foreach ($secondusers_last_total_price ?? [] as $index => $value)
                    <td style="background-color: #444 !important;color: #fff !important;text-align: center"><strong>{{ round((float) $value * 0.05, 2) }}</strong></td>
                @endforeach
            </tr>
            <tr>
                <td style="background-color: #444 !important;color: #fff !important;text-align: center"><strong>{{ 'Total tips' }}</strong></td>
                @foreach ($secondusers_last_total_tips ?? [] as $index => $value)
                    <td style="background-color: #444 !important;color: #fff !important;text-align: center"><strong>AED {{ number_format($value, 2, '.', '') }}</strong></td>
                @endforeach
            </tr>
            <tr>
                <td style="background-color: #444 !important;color: #fff !important;text-align: center"><strong>{{ __('field.total_tips_7_5_percent') }}</strong></td>
                @foreach ($secondusers_last_total_tips ?? [] as $index => $value)
                    <td style="background-color: #444 !important;color: #fff !important;text-align: center"><strong>{{ round((float) $value * 0.925, 2) }}</strong></td>
                @endforeach
            </tr>
            <tr>
                <td colspan="{{ count($secondusers) + 1 }}" style="background-color: #444 !important;color: #fff !important;text-align: center">
                    @php
                        $footer_total = 0;
                    @endphp
                    @foreach ($secondusers_last_total ?? [] as $index => $value)
                        @php
                            if ($index != 'total_without_free') {
                                $footer_total += $value;
                            }
                        @endphp
                    @endforeach
                    <strong>AED {{ number_format($footer_total, 2, '.', '') }}</strong>
                </td>
            </tr>
        </tfoot>
    </table>
    <br>
    
    <!-- THIRD TABLE -->
    @if ($restusers != '[]')
        <table class="table table-bordered daily-report-table">
            <thead>
                <tr>
                    <th style="width: 50px">{{ 'Date' }}</th>
                    @foreach ($restusers as $index => $value)
                        <th>{{ $value->name }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @if (!empty($result))
                    @foreach ($result['price'] as $date => $payments)
                        @php
                            $total = 0;
                        @endphp
                        <tr>
                            <td>{{ date('d-M-Y', strtotime($date)) }}</td>
                            @foreach ($restusers as $index => $value)
                                @if (optional($vacationsWorkerIds)[$date])
                                    @if (in_array($value->id, $vacationsWorkerIds[$date]))
                                        <td>
                                            <span style="background-color: yellow">OFF</span>
                                        </td>
                                        @continue
                                    @endif
                                @endif
                                @php
                                    if ($index != 'free') {
                                        $total += $result['price'][$date][$value->id] ?? 0;
                                    }
                                    $restusers_last_total[$value->id] = ($restusers_last_total[$value->id] ?? 0) + ($result['price'][$date][$value->id] ?? 0);
                                @endphp
                                <td>{{ number_format($result['price'][$date][$value->id] ?? 0, 2, '.', '') }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                @endif
            </tbody>
            <tfoot>
                <tr>
                    <td style="background-color: #444 !important;color: #fff !important;text-align: center">
                        <strong>{{ 'Total' }}</strong>
                    </td>
                    @foreach ($restusers_last_total ?? [] as $index => $value)
                        <td style="background-color: #444 !important;color: #fff !important;text-align: center"><strong>AED {{ number_format($value, 2, '.', '') }}</strong></td>
                    @endforeach
                </tr>
                <tr>
                    <td colspan="{{ count($restusers) + 1 }}" style="background-color: #444 !important;color: #fff !important;text-align: center">
                        @php
                            $footer_total = 0;
                        @endphp
                        @if (isset($restusers_last_total))
                            @foreach ($restusers_last_total as $index => $value)
                                @php
                                    if ($index != 'total_without_free') {
                                        $footer_total += $value;
                                    }
                                @endphp
                            @endforeach
                        @endif
                        <strong>AED {{ number_format($footer_total, 2, '.', '') }}</strong>
                    </td>
                </tr>
            </tfoot>
        </table>
    @endif
</div>