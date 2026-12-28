@extends('layouts/layoutMaster')
@section('title', $title)
@section('content')
<div class="luzori-page">
    <h1 class="lz-page-title mb-3">{{ $title }}</h1>
    <form method="get" class="row g-2 mb-3">
        <div class="col-md-3"><input class="form-control" type="date" name="from" value="{{ $from }}"></div>
        <div class="col-md-3"><input class="form-control" type="date" name="to" value="{{ $to }}"></div>
        <div class="col-md-2"><button class="btn btn-luzori-primary">{{ __('general.search') ?? 'Filter' }}</button></div>
    </form>
    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="card p-3"><div class="text-muted">{{ __('locale.cafe_orders') }}</div><div class="fs-3">{{ $summary['orders'] }}</div></div></div>
        <div class="col-md-4"><div class="card p-3"><div class="text-muted">{{ __('field.cafe_today_sales') }}</div><div class="fs-3">{{ number_format($summary['paid_total'], 2) }}</div></div></div>
        <div class="col-md-4"><div class="card p-3"><div class="text-muted">{{ __('field.cafe_refund') }}</div><div class="fs-3">{{ number_format($summary['refunds'], 2) }}</div></div></div>
    </div>
    <div class="card">
        <table class="table">
            <thead><tr><th>{{ __('field.item') }}</th><th>{{ __('field.quantity') }}</th><th>{{ __('field.total') }}</th></tr></thead>
            <tbody>
            @foreach($topItems as $row)
                <tr><td>{{ $row->item_name }}</td><td>{{ $row->qty }}</td><td>{{ number_format($row->total, 2) }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
