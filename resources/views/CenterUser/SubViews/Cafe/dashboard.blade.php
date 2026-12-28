@extends('layouts/layoutMaster')
@section('title', $title)
@section('content')
<div class="luzori-page">
    @include('CenterUser.SubViews.Cafe.partials.alerts')
    <div class="lz-page-toolbar">
        <div class="lz-page-title-wrap">
            <div class="lz-page-icon"><i class="ti ti-coffee"></i></div>
            <h1 class="lz-page-title">{{ $title }}</h1>
        </div>
        <div class="lz-page-actions">
            @if(auth('center_user')->user()?->can('ACCESS_CAFE_POS', 'center_api'))
                <a href="{{ route('center_user.cafe.pos') }}" class="btn btn-luzori-primary btn-sm">{{ __('locale.cafe_pos') }}</a>
            @endif
        </div>
    </div>
    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card p-3"><div class="text-muted">{{ __('field.cafe_today_orders') }}</div><div class="fs-3 fw-bold">{{ $stats['today_orders'] }}</div></div></div>
        <div class="col-md-3"><div class="card p-3"><div class="text-muted">{{ __('field.cafe_today_sales') }}</div><div class="fs-3 fw-bold">{{ number_format($stats['today_sales'], 2) }} {{ trim(get_currency()) }}</div></div></div>
        <div class="col-md-3"><div class="card p-3"><div class="text-muted">{{ __('field.cafe_open_orders') }}</div><div class="fs-3 fw-bold">{{ $stats['open_orders'] }}</div></div></div>
        <div class="col-md-3"><div class="card p-3"><div class="text-muted">{{ __('field.cafe_kitchen_tickets') }}</div><div class="fs-3 fw-bold">{{ $stats['kitchen_tickets'] }}</div></div></div>
    </div>
    <div class="card">
        <div class="card-header">{{ __('field.cafe_latest_orders') }}</div>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>#</th><th>{{ __('field.status') }}</th><th>{{ __('field.total') }}</th><th></th></tr></thead>
                <tbody>
                @forelse($latest as $order)
                    <tr>
                        <td>{{ $order->order_number }}</td>
                        <td>{{ __('field.cafe_status_' . $order->status) }}</td>
                        <td>{{ number_format($order->total, 2) }}</td>
                        <td><a href="{{ route('center_user.cafe.orders.show', $order->id) }}">{{ __('general.show') }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4">{{ __('field.cafe_no_orders') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
