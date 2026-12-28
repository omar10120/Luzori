@extends('layouts/layoutMaster')
@section('title', $title)
@section('content')
<div class="luzori-page">
    @include('CenterUser.SubViews.Cafe.partials.alerts')
    <div class="d-flex justify-content-between mb-3">
        <h1 class="lz-page-title mb-0">{{ $title }}</h1>
        <form method="get">
            <select name="station_id" class="form-select" onchange="this.form.submit()">
                <option value="">{{ __('field.cafe_all_stations') }}</option>
                @foreach($stations as $station)
                    <option value="{{ $station->id }}" @selected($stationId == $station->id)>{{ $station->localizedName() }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="row g-3">
        @forelse($tickets as $ticket)
            <div class="col-md-4">
                <div class="card p-3">
                    <div class="fw-bold">{{ $ticket->order?->order_number }} · {{ $ticket->station?->localizedName() }}</div>
                    <div class="text-muted mb-2">{{ $ticket->status }}</div>
                    @foreach($ticket->items as $item)
                        <div class="border-bottom py-1">
                            {{ $item->orderItem?->item_name }} x{{ $item->quantity }}
                            <form method="post" action="{{ route('center_user.cafe.kitchen.remake', $item->id) }}" class="d-inline">@csrf<button class="btn btn-xs btn-link">{{ __('field.cafe_remake') }}</button></form>
                        </div>
                    @endforeach
                    <div class="mt-2 d-flex gap-2">
                        <form method="post" action="{{ route('center_user.cafe.kitchen.start', $ticket->id) }}">@csrf<button class="btn btn-sm btn-outline-primary">{{ __('field.cafe_start') }}</button></form>
                        <form method="post" action="{{ route('center_user.cafe.kitchen.ready', $ticket->id) }}">@csrf<button class="btn btn-sm btn-success">{{ __('field.cafe_ready') }}</button></form>
                        @if($ticket->order?->status === 'ready')
                            <form method="post" action="{{ route('center_user.cafe.kitchen.complete', $ticket->cafe_order_id) }}">@csrf<button class="btn btn-sm btn-luzori-primary">{{ __('field.cafe_complete') }}</button></form>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12 text-muted">{{ __('field.cafe_no_tickets') }}</div>
        @endforelse
    </div>
</div>
@endsection
