@extends('layouts/layoutMaster')

@section('title', $title)

@section('vendor-style')
    @include('Admin.Components.datatable-css')
@endsection

@section('content')
    <div class="luzori-page container-fluid px-1 px-sm-2 px-md-4">
        @if (\Session::has('success'))
            <div class="alert alert-success">
                <div>{!! \Session::get('success') !!}</div>
            </div>
        @endif
        @if (\Session::has('error'))
            <div class="alert alert-danger">
                <div>{!! \Session::get('error') !!}</div>
            </div>
        @endif

        @include('Admin.Components.datatable-toolbar', ['title' => $title])

        <div class="row g-3 mb-3">
            @foreach (config('business_profiles.types', []) as $type)
                <div class="col-6 col-md-3">
                    <div class="card">
                        <div class="card-body py-3">
                            <div class="text-muted small">{{ __('field.business_type_' . $type) }}</div>
                            <div class="fs-4 fw-semibold">{{ (int) ($centersByType[$type] ?? 0) }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card lz-table-card mb-3">
            <div class="card-body py-3">
                <label class="form-label mb-1" for="filter_business_type">{{ __('field.business_type') }}</label>
                <select id="filter_business_type" class="form-select" style="max-width: 16rem;">
                    <option value="">{{ __('field.all_business_types') }}</option>
                    @foreach (config('business_profiles.types', []) as $type)
                        <option value="{{ $type }}">{{ __('field.business_type_' . $type) }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="card lz-table-card">
            <div class="card-body">
                {{ $dataTable->table() }}
            </div>
        </div>
    </div>
@endsection

@section('vendor-script')
    @include('Admin.Components.datatable-js')
@endsection

@section('page-script')
    {{ $dataTable->scripts(attributes: ['type' => 'module']) }}
    <script>
        document.getElementById('filter_business_type')?.addEventListener('change', function () {
            if (window.LaravelDataTables && window.LaravelDataTables['centers-table']) {
                window.LaravelDataTables['centers-table'].ajax.reload();
            }
        });
    </script>
@endsection
