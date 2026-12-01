@extends('layouts/layoutMaster')

@section('title', __('locale.staff_report'))

@section('vendor-style')
    @include('CenterUser.Components.report-page-styles')
@endsection

@section('content')
    <div class="luzori-page lz-report-page">
        @include('CenterUser.Components.breadcrumbs', [
            'menu' => __('locale.reports'),
            'menu_link' => null,
            'title' => __('locale.staff_report'),
        ])

        <div class="lz-page-toolbar">
            <div class="lz-page-title-wrap">
                <div class="lz-page-icon">
                    <i class="ti ti-users"></i>
                </div>
                <h1 class="lz-page-title">{{ __('locale.staff_report') }}</h1>
            </div>
        </div>

        <div class="card lz-form-card">
            <div class="card-body">
                <div class="lz-report-filters">
                    <form method="get" action="{{ route('center_user.reports.staff-report') }}" id="staffReportForm">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-2">
                                <label class="lz-field-label">{{ __('field.year') }}</label>
                                <select class="form-control select" name="year" id="staffYear">
                                    @if (!empty($years))
                                        @foreach ($years as $year)
                                            @php
                                                $selected = ((int) $year->year === (int) $selected_year) ? 'selected' : '';
                                            @endphp
                                            <option {{ $selected }} value="{{ $year->year }}">{{ $year->year }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="lz-field-label">{{ __('field.month') }}</label>
                                <select class="form-control select" name="month" id="staffMonth">
                                    @for ($i = 1; $i <= 12; $i++)
                                        @php
                                            $selected = ((int) $i === (int) $selected_month) ? 'selected' : '';
                                        @endphp
                                        <option {{ $selected }} value="{{ $i }}">
                                            {{ date('F', mktime(0, 0, 0, $i, 10)) }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="lz-field-label">{{ __('field.from') }}</label>
                                <input type="date" class="form-control" name="date_from" id="staffDateFrom"
                                    value="{{ $selected_date_from }}" required>
                            </div>
                            <div class="col-md-2">
                                <label class="lz-field-label">{{ __('field.to') }}</label>
                                <input type="date" class="form-control" name="date_to" id="staffDateTo"
                                    value="{{ $selected_date_to }}" required>
                            </div>
                            <div class="col-md-2">
                                <label class="lz-field-label">{{ __('field.branch') }}</label>
                                <select class="form-control" name="branch_id">
                                    @if (get_user_role() == 1 || get_user_role() == 3)
                                        <option value="">{{ __('field.all_branches') }}</option>
                                    @endif
                                    @if (!empty($branches))
                                        @foreach ($branches as $branch)
                                            @php
                                                $selected = ((int) $branch->id === (int) $selected_branch) ? 'selected' : '';
                                            @endphp
                                            <option {{ $selected }} value="{{ $branch->id }}">{{ $branch->name }}
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                            <div class="col-md-2">
                                <div class="lz-report-actions">
                                    <button class="btn btn-luzori-primary" type="submit">
                                        <i class="ti ti-eye me-1"></i>{{ __('field.view') }}
                                    </button>
                                    <a target="_blank"
                                        href="{{ route('center_user.reports.staff-report', [
                                            'year' => $selected_year,
                                            'month' => $selected_month,
                                            'date_from' => $selected_date_from,
                                            'date_to' => $selected_date_to,
                                            'branch_id' => $selected_branch,
                                            'is_pdf' => true,
                                        ]) }}"
                                        class="btn btn-luzori-gold">
                                        <i class="ti ti-file-type-pdf me-1"></i>PDF
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="lz-report-result">
                    {!! $template !!}
                </div>
            </div>
        </div>
    </div>
@endsection

@section('page-script')
    <script>
        (function () {
            var yearEl = document.getElementById('staffYear');
            var monthEl = document.getElementById('staffMonth');
            var fromEl = document.getElementById('staffDateFrom');
            var toEl = document.getElementById('staffDateTo');
            if (!yearEl || !monthEl || !fromEl || !toEl) return;

            function pad(n) { return n < 10 ? '0' + n : String(n); }

            function syncRangeFromYearMonth() {
                var y = parseInt(yearEl.value, 10);
                var m = parseInt(monthEl.value, 10);
                if (!y || !m) return;
                var last = new Date(y, m, 0).getDate();
                fromEl.value = y + '-' + pad(m) + '-01';
                toEl.value = y + '-' + pad(m) + '-' + pad(last);
            }

            yearEl.addEventListener('change', syncRangeFromYearMonth);
            monthEl.addEventListener('change', syncRangeFromYearMonth);
        })();
    </script>
@endsection
