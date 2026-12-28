@extends('layouts/layoutMaster')
@section('title', $title)
@section('content')
<div class="luzori-page">
    @include('CenterUser.SubViews.Cafe.partials.alerts')
    <h1 class="lz-page-title mb-3">{{ $order->order_number }}</h1>
    <p>{{ __('field.status') }}: {{ __('field.cafe_status_' . $order->status) }} · {{ __('field.total') }}: {{ number_format($order->total, 2) }}</p>
    @if($order->sale_id)
        <a href="{{ route('center_user.sales.print', $order->sale_id) }}" class="btn btn-sm btn-outline-primary mb-3">{{ __('field.cafe_receipt') }}</a>
    @endif
    <div class="card mb-3">
        <table class="table">
            <thead><tr><th>{{ __('field.item') }}</th><th>{{ __('field.quantity') }}</th><th>{{ __('field.total') }}</th></tr></thead>
            <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td>{{ $item->item_name }} {{ $item->variant_name }}<br><small>{{ $item->modifiers->pluck('modifier_name')->implode(', ') }}</small></td>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ number_format($item->line_total, 2) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @if(in_array($order->status, ['draft','reserved','payment_pending']))
        <form method="post" action="{{ route('center_user.cafe.orders.cancel', $order->id) }}" class="mb-3">@csrf<button class="btn btn-outline-danger">{{ __('general.cancel') }}</button></form>
    @endif
    @if(in_array($order->payment_status, ['paid','partially_refunded']))
        <form method="post" action="{{ route('center_user.cafe.orders.refund', $order->id) }}" class="card p-3">
            @csrf
            <input type="hidden" name="type" value="full">
            <textarea class="form-control mb-2" name="reason" placeholder="{{ __('field.cafe_refund_reason') }}"></textarea>
            <button class="btn btn-danger">{{ __('field.cafe_refund') }}</button>
        </form>
    @endif
    @foreach($order->refunds as $refund)
        @if($refund->status === 'pending')
            <form method="post" action="{{ route('center_user.cafe.orders.refund.approve', [$order->id, $refund->id]) }}" class="mt-2">@csrf<button class="btn btn-sm btn-warning">{{ __('field.cafe_approve_refund') }}</button></form>
        @endif
    @endforeach
</div>
@endsection
