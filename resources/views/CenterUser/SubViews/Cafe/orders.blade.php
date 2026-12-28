@extends('layouts/layoutMaster')
@section('title', $title)
@section('content')
<div class="luzori-page">
    @include('CenterUser.SubViews.Cafe.partials.alerts')
    <h1 class="lz-page-title mb-3">{{ $title }}</h1>
    <div class="card">
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>#</th><th>{{ __('field.status') }}</th><th>{{ __('field.total') }}</th><th></th></tr></thead>
                <tbody>
                @foreach($orders as $order)
                    <tr>
                        <td>{{ $order->order_number }}</td>
                        <td>{{ __('field.cafe_status_' . $order->status) }}</td>
                        <td>{{ number_format($order->total, 2) }}</td>
                        <td><a href="{{ route('center_user.cafe.orders.show', $order->id) }}">{{ __('general.show') }}</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $orders->links() }}</div>
    </div>
</div>
@endsection
