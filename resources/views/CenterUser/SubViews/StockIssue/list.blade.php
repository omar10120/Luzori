@extends('layouts/layoutMaster')

@section('title', $title)

@section('vendor-style')
    @include('CenterUser.Components.datatable-css')
    <style>
        .lz-stockissues-table .lz-order-num { font-weight: 700; color: #002b26; }
        .lz-stockissues-table .lz-cost { font-weight: 700; color: #002b26; white-space: nowrap; }
        .lz-stockissues-table .lz-status-badge {
            display: inline-flex; align-items: center; padding: 0.28rem 0.7rem;
            border-radius: 999px; font-size: 0.72rem; font-weight: 700; text-transform: capitalize;
        }
        .lz-stockissues-table .lz-status-badge.is-received { background: #e6f3ee; color: #1a6b5a; }
        .lz-stockissues-table .lz-status-badge.is-ordered { background: #f3ebe0; color: #8a6a3d; }
        .lz-stockissues-table .lz-status-badge.is-reception-receive { background: #e8eef7; color: #2f4d7a; }
    </style>
@endsection

@section('content')
    <div class="luzori-page lz-stockissues-page">
        @if (\Session::has('success'))
            <div class="alert alert-success"><div>{!! \Session::get('success') !!}</div></div>
        @endif
        @if (\Session::has('error'))
            <div class="alert alert-danger"><div>{!! \Session::get('error') !!}</div></div>
        @endif

        <div class="lz-page-toolbar">
            <div class="lz-page-title-wrap">
                <div class="lz-page-icon"><i class="ti ti-package-off"></i></div>
                <h1 class="lz-page-title">{{ __('general.manage') }} {{ $title }}</h1>
            </div>
            <div class="lz-page-actions">
                @if(auth('center_user')->user()?->can('CREATE_STOCKISSUES', 'center_api'))
                    <a href="{{ route('center_user.stockissues.create') }}" class="btn btn-luzori-primary btn-sm mx-1 px-3 py-2">
                        {{ __('general.add_new') }} <i class="ti ti-plus"></i>
                    </a>
                @endif
            </div>
        </div>

        <div class="card lz-table-card">
            <div class="card-body">
                {{ $dataTable->table(['class' => 'table lz-stockissues-table']) }}
            </div>
        </div>
    </div>
@endsection

@section('vendor-script')
    @include('CenterUser.Components.datatable-js')
@endsection

@section('page-script')
    {{ $dataTable->scripts() }}
@endsection
