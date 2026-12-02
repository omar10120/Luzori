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
        vertical-align: top;
    }

    .daily-report-table strong {
        font-weight: 700 !important; /* Changed from 300 to make text bold and clear in PDF */
        font-size: 12px;
    }

    .table-responsive {
        font-size: 12px;
        overflow-x: auto; /* Enables horizontal scroll */
        -webkit-print-color-adjust: exact !important; /* Force PDF to print background colors */
        print-color-adjust: exact !important;
    }

    /* ── Sticky Top Row (Headers) ── */
    .table-responsive table thead th {
        position: sticky;
        top: 0;
        background-color: #f8f9fa; /* Light background to cover content */
        z-index: 2;
        box-shadow: 0 2px 2px -1px rgba(0, 0, 0, 0.15);
    }

    /* ── Sticky Top-Left Corner (Date Header) ── */
    .table-responsive table thead th:first-child {
        z-index: 4; /* Stays on top of everything */
        left: 0;
        background-color: #f8f9fa;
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
        background-color: #444 !important; /* Darker background for better PDF contrast */
        z-index: 3;
        box-shadow: 2px 0 5px -2px rgba(0, 0, 0, 0.15);
    }

    @media print {
        /* 1. Force the page to be Landscape */
        @page {
            size: A4 landscape; /* or letter landscape */
            margin: 5mm;
        }

        /* 2. Force the browser to act like a big desktop screen */
        body, html {
            min-width: 1400px !important; /* Forces the menu to stay visible */
            width: 100% !important;
            background-color: #fff !important;
        }

        /* 3. Scale the entire page down so it fits the paper */
        /* You can adjust the 65% up or down to make it bigger/smaller */
        .wrapper, .main-content, body {
            zoom: 65% !important; 
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        /* 4. Ensure the sidebar stays visible */
        .sidebar {
            display: block !important;
            position: relative !important;
            float: left !important;
        }

        /* 5. Make sure the table doesn't get cut off */
        .table-responsive {
            overflow: visible !important;
            display: block !important;
        }

        /* 6. Keep table rows together */
        tr {
            page-break-inside: avoid;
        }
    }
</style>
<br>

<div class="table-responsive">
    <table class="table table-bordered daily-report-table">
        <thead>
            <tr>
                <th style="width: 70px">{{ __('field.date') }}</th>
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
                                    $total_prices += $result['price'][$date][$value->id];
                                    $total_tips += $result['tips'][$date][$value->id];
                                    $total += $result['price'][$date][$value->id];
                                    // Tips removed from row total
                                }
                                $firstusers_last_total_price[$value->id] += $result['price'][$date][$value->id];
                                $firstusers_last_total_tips[$value->id] += $result['tips'][$date][$value->id];
                                $firstusers_last_total[$value->id] += $result['price'][$date][$value->id];
                                // Tips removed from footer total
                            @endphp
                            <td>{{ number_format($result['price'][$date][$value->id], 2, '.', '') }}
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            @endif
        </tbody>
        <tfoot>

            <tr>
                <td style="background-color: #444;color: #fff;text-align: center"><strong>{{ 'Total prices' }}</strong>
                </td>
                @foreach ($firstusers_last_total_price as $index => $value)
                    <td style="background-color: #444;color: #fff;text-align: center"><strong>AED
                            {{ number_format($value, 2, '.', '') }}</strong></td>
                @endforeach
            </tr>
            <tr>
                <td style="background-color: #444;color: #fff;text-align: center"><strong>{{ __('field.total_prices_5_percent') }}</strong>
                </td>
                @foreach ($firstusers_last_total_price as $index => $value)
                    <td style="background-color: #444;color: #fff;text-align: center"><strong>
                            {{ round((float) $value * 0.05, 2) }}</strong></td>
                @endforeach
            </tr>
            <tr>
                <td style="background-color: #444;color: #fff;text-align: center"><strong>{{ 'Total tips' }}</strong>
                </td>
                @foreach ($firstusers_last_total_tips as $index => $value)
                    <td style="background-color: #444;color: #fff;text-align: center"><strong>AED
                            {{ number_format($value, 2, '.', '') }}</strong></td>
                @endforeach
            </tr>
            <tr>
                <td style="background-color: #444;color: #fff;text-align: center"><strong>{{ __('field.total_tips_7_5_percent') }}</strong>
                </td>
                @foreach ($firstusers_last_total_tips as $index => $value)
                    <td style="background-color: #444;color: #fff;text-align: center"><strong>
                            {{ round((float) $value * 0.925, 2) }}</strong></td>
                @endforeach
            </tr>
            <tr>
                <td colspan="{{ count($firstusers) + 1 }}"
                    style="background-color: #444;color: #fff;text-align: center">
                    @php
                        $footer_total = 0;
                    @endphp
                    @foreach ($firstusers_last_total as $index => $value)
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
    <table class="table table-bordered daily-report-table">
        <thead>
            <tr>
                <th style="width: 70px">{{ 'Date' }}</th>
                @foreach ($secondusers as $index => $value)
                    <th>{{ $value->name }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @if (!empty($result))
                @foreach ($result['price'] as $date => $payments)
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
                                    $total += $result['price'][$date][$value->id];
                                    $total_prices += $result['price'][$date][$value->id];
                                    $total_tips += $result['tips'][$date][$value->id];
                                    // Tips removed from row total
                                }
                                $secondusers_last_total[$value->id] += $result['price'][$date][$value->id];
                                $secondusers_last_total_tips[$value->id] += $result['tips'][$date][$value->id];
                                $secondusers_last_total_price[$value->id] += $result['price'][$date][$value->id];
                                // Tips removed from footer total
                            @endphp
                            <td>{{ number_format($result['price'][$date][$value->id], 2, '.', '') }}
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            @endif
        </tbody>
        <tfoot>
            <tr>
                <td style="background-color: #444;color: #fff;text-align: center"><strong>{{ 'Total Prices' }}</strong>
                </td>
                @foreach ($secondusers_last_total_price as $index => $value)
                    <td style="background-color: #444;color: #fff;text-align: center"><strong>AED
                            {{ number_format($value, 2, '.', '') }}</strong></td>
                @endforeach
            </tr>
            <tr>
                <td style="background-color: #444;color: #fff;text-align: center"><strong>{{ __('field.total_prices_5_percent') }}</strong>
                </td>
                @foreach ($secondusers_last_total_price as $index => $value)
                    <td style="background-color: #444;color: #fff;text-align: center"><strong>
                            {{ round((float) $value * 0.05, 2) }}</strong></td>
                @endforeach
            </tr>
            <tr>
                <td style="background-color: #444;color: #fff;text-align: center"><strong>{{ 'Total tips' }}</strong>
                </td>
                @foreach ($secondusers_last_total_tips as $index => $value)
                    <td style="background-color: #444;color: #fff;text-align: center"><strong>AED
                            {{ number_format($value, 2, '.', '') }}</strong></td>
                @endforeach
            </tr>
            <tr>
                <td style="background-color: #444;color: #fff;text-align: center"><strong>{{ __('field.total_tips_7_5_percent') }}</strong>
                </td>
                @foreach ($secondusers_last_total_tips as $index => $value)
                    <td style="background-color: #444;color: #fff;text-align: center"><strong>
                            {{ round((float) $value * 0.925, 2) }}</strong></td>
                @endforeach
            </tr>
            <tr>
                <td colspan="{{ count($secondusers) + 1 }}"
                    style="background-color: #444;color: #fff;text-align: center">
                    @foreach ($secondusers_last_total as $index => $value)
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
    @if ($restusers != '[]')
        <table class="table table-bordered daily-report-table">
            <thead>
                <tr>
                    <th style="width: 70px">{{ 'Date' }}</th>
                    @foreach ($restusers as $index => $value)
                        <th>{{ $value->name }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @if (!empty($result))
                    @foreach ($result['price'] as $date => $payments)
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
                                        $total += $result['price'][$date][$value->id];
                                    }
                                    $restusers_last_total[$value->id] += $result['price'][$date][$value->id];
                                    // Tips removed from footer total
                                @endphp
                                <td>{{ number_format($result['price'][$date][$value->id], 2, '.', '') }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                @endif
            </tbody>
            <tfoot>
                <tr>
                    <td style="background-color: #444;color: #fff;text-align: center">
                        <strong>{{ 'Total' }}</strong>
                    </td>
                    @foreach ($restusers_last_total as $index => $value)
                        <td style="background-color: #444;color: #fff;text-align: center"><strong>AED
                                {{ number_format($value, 2, '.', '') }}</strong></td>
                    @endforeach
                </tr>
                <tr>
                    <td colspan="{{ count($restusers) + 1 }}"
                        style="background-color: #444;color: #fff;text-align: center">
                        @php
                            $footer_total = 0;
                        @endphp
                        {{-- Fixed Typo: Changed $lasrestusers_last_totalt_total to $restusers_last_total --}}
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