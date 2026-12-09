@extends('layouts/layoutMaster')

@section('title', __('locale.stock_orders_report'))

@section('vendor-style')
    @include('CenterUser.Components.report-page-styles')
@endsection

@section('content')
    <div class="luzori-page lz-report-page">
        @include('CenterUser.Components.breadcrumbs', [
            'menu' => __('locale.reports'),
            'menu_link' => null,
            'title' => __('locale.stock_orders_report'),
        ])

        <div class="lz-page-toolbar">
            <div class="lz-page-title-wrap">
                <div class="lz-page-icon">
                    <i class="ti ti-truck-delivery"></i>
                </div>
                <h1 class="lz-page-title">{{ __('locale.stock_orders_report') }}</h1>
            </div>
        </div>

        <div class="card lz-form-card">
            <div class="card-body">
                <div class="lz-report-filters">
                    <form method="get" action="{{ route('center_user.reports.stock-orders-report') }}">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-2">
                                <label class="lz-field-label">{{ __('field.start_date') }}</label>
                                <input type="date" value="{{ $startDate }}" name="start_date" class="form-control">
                            </div>
                            <div class="col-md-2">
                                <label class="lz-field-label">{{ __('field.end_date') }}</label>
                                <input type="date" value="{{ $endDate }}" name="end_date" class="form-control">
                            </div>
                            <div class="col-md-2">
                                <label class="lz-field-label">{{ __('field.status') }}</label>
                                <select class="form-control" name="status">
                                    <option value="">{{ __('general.all') }}</option>
                                    @foreach ($statuses as $statusOption)
                                        <option value="{{ $statusOption }}" @selected($status === $statusOption)>
                                            {{ $statusOption }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="lz-field-label">{{ __('field.source_type') }}</label>
                                <select class="form-control" name="source_type">
                                    <option value="">{{ __('general.all') }}</option>
                                    <option value="supplier" @selected($sourceType === 'supplier')>supplier</option>
                                    <option value="main_stock" @selected($sourceType === 'main_stock')>main_stock</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="lz-field-label">{{ __('field.branch') }}</label>
                                <select class="form-control" name="branch_id">
                                    @if (get_user_role() == 1)
                                        <option value="">{{ __('field.all_branches') }}</option>
                                    @endif
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}" @selected((int) $selected_branch === (int) $branch->id)>
                                            {{ $branch->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <div class="lz-report-actions">
                                    <button class="btn btn-luzori-primary">
                                        <i class="ti ti-eye me-1"></i>{{ __('field.view') }}
                                    </button>
                                    <a target="_blank"
                                        href="{{ route('center_user.reports.stock-orders-report', array_filter([
                                            'start_date' => $startDate,
                                            'end_date' => $endDate,
                                            'status' => $status,
                                            'source_type' => $sourceType,
                                            'branch_id' => $selected_branch,
                                            'is_pdf' => true,
                                        ])) }}"
                                        class="btn btn-luzori-gold">
                                        <i class="ti ti-file-type-pdf me-1"></i>PDF
                                    </a>
                                    <a href="{{ route('center_user.reports.stock-distribution-report') }}" class="btn btn-luzori-beige">
                                        <i class="ti ti-arrows-split-2 me-1"></i>{{ __('locale.stock_distribution_report') }}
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
