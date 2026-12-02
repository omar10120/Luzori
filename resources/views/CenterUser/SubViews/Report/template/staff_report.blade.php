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
        font-weight: 700 !important; /* Bold text for PDF clarity */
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

    /* ── Sticky Top-Left Corner (Date Header) ── */
    .table-responsive table thead th:first-child {
        z-index: 4;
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
        background-color: #444 !important;
        z-index: 3;
        box-shadow: 2px 0 5px -2px rgba(0, 0, 0, 0.15);
    }

    /* =========================================
       PRINT ONLY STYLES (Ctrl + P)
       ========================================= */
    @media print {
        /* 1. Force Landscape to fit the wide table */
        @page {
            size: landscape;
            margin: 10mm;
        }

        /* 2. Hide the Sidebar, Navbar, Filters, and Buttons */
        .sidebar, 
        .navbar, 
        .header, 
        .topbar, 
        .footer, 
        .filters, 
        form,
        button,
        .btn {
            display: none !important;
        }

        /* 3. Make the content area take the full page width */
        body, 
        html, 
        .main-content, 
        .container,
        .content-wrapper {
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            background-color: #fff !important;
        }

        /* 4. Make sure the table doesn't break horizontally */
        .table-responsive {
            overflow: visible !important;
        }

        /* 5. Repeat table headers on every printed page */
        thead {
            display: table-header-group !important;
        }

        /* 6. Prevent table rows from splitting across pages */
        tr {
            page-break-inside: avoid !important;
        }
        
        /* 7. Ensure colors print perfectly */
        .daily-report-table tfoot td {
            background-color: #444 !important;
            color: #ffffff !important;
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