@php
    $fontFamily = App::getLocale() == 'ar' ? 'Cairo' : 'Poppins';
    $reportSettings = $reportSettings ?? new \App\Models\ReportSetting();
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
        font-weight: 300;
        font-size: 12px;
    }

    .table-responsive {
        font-size: 12px;
        overflow-x: auto; /* Enables horizontal scroll */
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
        background-color: #666 !important; /* Keeps dark background */
        z-index: 3;
        box-shadow: 2px 0 5px -2px rgba(0, 0, 0, 0.15);
    }
</style>
<br>

<div class="table-responsive">
    <!-- Table 1: First Users -->
    <table class="table table-bordered">
        <thead>
            <tr>
                <th style="width: 70px">{{ 'Date' }}</th>
                @foreach ($firstusers as $index => $value)
                    <th>{{ $value->name }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @if (!empty($result))
                @foreach ($result['tips'] as $date => $payments)
                    @php
                        $total = 0;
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
                                    $total += $result['tips'][$date][$value->id];
                                }

                                $firstusers_last_total[$value->id] += $result['tips'][$date][$value->id];
                            @endphp
                            <td>{{ number_format($result['tips'][$date][$value->id], 2, '.', '') }}</td>
                        @endforeach
                    </tr>
                @endforeach
            @endif
        </tbody>
        <tfoot>
            @if ($reportSettings->tips_show_total)
                <tr>
                    <td style="background-color: #666;color: #fff;text-align: center"><strong>{{ 'Total' }}</strong>
                    </td>
                    @foreach ($firstusers_last_total as $index => $value)
                        <td style="background-color: #666;color: #fff;text-align: center"><strong>AED
                                {{ number_format($value, 2, '.', '') }}</strong></td>
                    @endforeach
                </tr>
            @endif

            @php
                $total_ = 0;
                if ($reportSettings->tips_show_percentage) {
                    foreach ($firstusers_last_total as $value) {
                        $total_ += $value - ($reportSettings->tips_percentage / 100) * $value;
                    }
                }
            @endphp

            @if ($reportSettings->tips_show_percentage)
                <tr>
                    <td style="background-color: #666;color: #fff;text-align: center">
                        <strong>tips - {{ $reportSettings->tips_percentage }}%</strong>
                    </td>
                    @foreach ($firstusers_last_total as $index => $value)
                        @php
                            $value_ = $value - ($reportSettings->tips_percentage / 100) * $value;
                        @endphp
                        <td style="background-color: #666;color: #fff;text-align: center"><strong>AED
                                {{ number_format($value_, 2, '.', '') }}</strong></td>
                    @endforeach
                </tr>
            @endif

            <tr>
                <td colspan="{{ count($firstusers) + 1 }}" style="background-color: #666;color: #fff;text-align: center">
                    @php $footer_total = 0; @endphp
                    @foreach ($firstusers_last_total as $index => $value)
                        @php if ($index != 'total_without_free') { $footer_total += $value; } @endphp
                    @endforeach
                    <strong>Total : AED {{ number_format($footer_total, 2, '.', '') }}</strong>
                </td>
            </tr>

            @if ($reportSettings->tips_show_percentage)
                <tr>
                    <td colspan="{{ count($firstusers) + 1 }}"
                        style="background-color: #666;color: #fff;text-align: center">
                        <strong>tips - {{ $reportSettings->tips_percentage }}% : AED
                            {{ number_format($total_, 2, '.', '') }}</strong>
                    </td>
                </tr>
            @endif
        </tfoot>
    </table>

    <br>

    <!-- Table 2: Second Users -->
    <table class="table table-bordered">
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
                @foreach ($result['tips'] as $date => $payments)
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
                                    $total += $result['tips'][$date][$value->id];
                                }
                                $secondusers_last_total[$value->id] += $result['tips'][$date][$value->id];
                            @endphp
                            <td>{{ number_format($result['tips'][$date][$value->id], 2, '.', '') }}</td>
                        @endforeach
                    </tr>
                @endforeach
            @endif
        </tbody>
        <tfoot>
            @if ($reportSettings->tips_show_total)
                <tr>
                    <td style="background-color: #666;color: #fff;text-align: center"><strong>{{ 'Total' }}</strong>
                    </td>
                    @foreach ($secondusers_last_total as $index => $value)
                        <td style="background-color: #666;color: #fff;text-align: center"><strong>AED
                                {{ number_format($value, 2, '.', '') }}</strong></td>
                    @endforeach
                </tr>
            @endif

            @php
                $total_ = 0;
                if ($reportSettings->tips_show_percentage) {
                    foreach ($secondusers_last_total as $value) {
                        $total_ += $value - ($reportSettings->tips_percentage / 100) * $value;
                    }
                }
            @endphp

            @if ($reportSettings->tips_show_percentage)
                <tr>
                    <td style="background-color: #666;color: #fff;text-align: center"><strong>tips -
                            {{ $reportSettings->tips_percentage }}%</strong></td>
                    @foreach ($secondusers_last_total as $index => $value)
                        @php
                            $value_ = $value - ($reportSettings->tips_percentage / 100) * $value;
                        @endphp
                        <td style="background-color: #666;color: #fff;text-align: center"><strong>AED
                                {{ number_format($value_, 2, '.', '') }}</strong></td>
                    @endforeach
                </tr>
            @endif

            <tr>
                <td colspan="{{ count($secondusers) + 1 }}"
                    style="background-color: #666;color: #fff;text-align: center">
                    @foreach ($secondusers_last_total as $index => $value)
                        @php if ($index != 'total_without_free') { $footer_total += $value; } @endphp
                    @endforeach
                    <strong>AED {{ number_format($footer_total, 2, '.', '') }}</strong>
                </td>
            </tr>

            @if ($reportSettings->tips_show_percentage)
                <tr>
                    <td colspan="{{ count($secondusers) + 1 }}"
                        style="background-color: #666;color: #fff;text-align: center">
                        <strong>tips - {{ $reportSettings->tips_percentage }}% : AED
                            {{ number_format($total_, 2, '.', '') }}</strong>
                    </td>
                </tr>
            @endif
        </tfoot>
    </table>

    <br>

    <!-- Table 3: Rest Users -->
    @if ($restusers != '[]')
        <table class="table table-bordered">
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
                    @foreach ($result['tips'] as $date => $payments)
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
                                        $total += $result['tips'][$date][$value->id];
                                    }
                                    $restusers_last_total[$value->id] += $result['tips'][$date][$value->id];
                                @endphp
                                <td>{{ number_format($result['tips'][$date][$value->id], 2, '.', '') }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                @endif
            </tbody>
            <tfoot>
                @if ($reportSettings->tips_show_total)
                    <tr>
                        <td style="background-color: #666;color: #fff;text-align: center">
                            <strong>{{ 'Total' }}</strong>
                        </td>
                        @foreach ($restusers_last_total as $index => $value)
                            <td style="background-color: #666;color: #fff;text-align: center"><strong>AED
                                    {{ number_format($value, 2, '.', '') }}</strong></td>
                        @endforeach
                    </tr>
                @endif

                @php
                    $total_ = 0;
                    if ($reportSettings->tips_show_percentage) {
                        foreach ($restusers_last_total as $value) {
                            $total_ += $value - ($reportSettings->tips_percentage / 100) * $value;
                        }
                    }
                @endphp

                @if ($reportSettings->tips_show_percentage)
                    <tr>
                        <td style="background-color: #666;color: #fff;text-align: center"><strong>tips -
                                {{ $reportSettings->tips_percentage }}%</strong></td>
                        @foreach ($restusers_last_total as $index => $value)
                            @php
                                $value_ = $value - ($reportSettings->tips_percentage / 100) * $value;
                            @endphp
                            <td style="background-color: #666;color: #fff;text-align: center"><strong>AED
                                    {{ number_format($value_, 2, '.', '') }}</strong></td>
                        @endforeach
                    </tr>
                @endif

                <tr>
                    <td colspan="{{ count($restusers) + 1 }}"
                        style="background-color: #666;color: #fff;text-align: center">
                        @if (isset($restusers_last_total))
                            @foreach ($restusers_last_total as $index => $value)
                                @php if ($index != 'total_without_free') { $footer_total += $value; } @endphp
                            @endforeach
                        @endif
                        <strong>AED {{ number_format($footer_total, 2, '.', '') }}</strong>
                    </td>
                </tr>

                @if ($reportSettings->tips_show_percentage)
                    <tr>
                        <td colspan="{{ count($restusers) + 1 }}"
                            style="background-color: #666;color: #fff;text-align: center">
                            <strong>tips - {{ $reportSettings->tips_percentage }}% : AED
                                {{ number_format($total_, 2, '.', '') }}</strong>
                        </td>
                    </tr>
                @endif
            </tfoot>
        </table>
    @endif
</div>