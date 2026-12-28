@extends('layouts/layoutMaster')
@section('title', $title)
@section('content')
<div class="luzori-page">
    @include('CenterUser.SubViews.Cafe.partials.alerts')
    <h1 class="lz-page-title mb-3">{{ $title }}</h1>
    <form method="post" action="{{ route('center_user.cafe.settings.save') }}" class="card p-3 mb-4">
        @csrf
        <label class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="cafe_refund_requires_approval" value="1" @checked($refundApproval === '1')>
            {{ __('field.cafe_refund_requires_approval') }}
        </label>
        <button class="btn btn-luzori-primary">{{ __('general.save') }}</button>
    </form>
    <div class="card p-3 mb-4">
        <h5>{{ __('field.cafe_units') }}</h5>
        <ul>@foreach($units as $unit)<li>{{ $unit->code }} ({{ $unit->dimension }})</li>@endforeach</ul>
        <h5>{{ __('field.cafe_conversions') }}</h5>
        <ul>@foreach($conversions as $row)<li>{{ $row->from_unit }} → {{ $row->to_unit }} = {{ $row->factor }}</li>@endforeach</ul>
    </div>
    <div class="card p-3">
        <h5>{{ __('field.cafe_failed_outbox') }}</h5>
        @forelse($failedOutbox as $row)
            <div class="d-flex justify-content-between border-bottom py-2">
                <span>{{ $row->event_type }} #{{ $row->aggregate_id }} · {{ $row->last_error }}</span>
                <form method="post" action="{{ route('center_user.cafe.settings.outbox.retry', $row->id) }}">@csrf<button class="btn btn-sm btn-outline-primary">{{ __('field.cafe_retry') }}</button></form>
            </div>
        @empty
            <div class="text-muted">{{ __('field.cafe_no_failed_outbox') }}</div>
        @endforelse
    </div>
</div>
@endsection
