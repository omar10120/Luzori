@extends('layouts/layoutMaster')
@section('title', $title)
@section('content')
<div class="luzori-page">
    @include('CenterUser.SubViews.Cafe.partials.alerts')
    <h1 class="lz-page-title mb-3">{{ $title }}</h1>
    <form method="post" action="{{ route('center_user.cafe.waste.store') }}" class="card p-3 mb-4">
        @csrf
        <div class="row g-2">
            <div class="col-md-3">
                <select class="form-select" name="cafe_waste_reason" required>
                    <option value="spill">{{ __('field.cafe_waste_spill') }}</option>
                    <option value="expired">{{ __('field.cafe_waste_expired') }}</option>
                    <option value="prep_error">{{ __('field.cafe_waste_prep_error') }}</option>
                    <option value="other">{{ __('field.cafe_waste_other') }}</option>
                </select>
            </div>
            <div class="col-md-4">
                <select class="form-select" name="items[0][product_id]" required>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}">{{ $product->translation?->name ?? $product->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><input class="form-control" name="items[0][quantity]" type="number" step="0.001" required></div>
            <div class="col-md-3"><input class="form-control" name="items[0][reason]" value="Cafe waste" required></div>
            <div class="col-md-2"><button class="btn btn-luzori-primary w-100">{{ __('general.add') }}</button></div>
        </div>
    </form>
    <div class="card">
        <table class="table">
            <thead><tr><th>#</th><th>{{ __('field.status') }}</th><th></th></tr></thead>
            <tbody>
            @foreach($issues as $issue)
                <tr>
                    <td>{{ $issue->issue_number }} · {{ $issue->cafe_waste_reason }}</td>
                    <td>{{ $issue->approval_status }} / {{ $issue->status }}</td>
                    <td>
                        @if($issue->approval_status === 'pending' && auth('center_user')->user()?->can('APPROVE_CAFE_WASTE', 'center_api'))
                            <form method="post" action="{{ route('center_user.cafe.waste.approve', $issue->id) }}">@csrf<button class="btn btn-sm btn-success">{{ __('general.confirm') }}</button></form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="p-3">{{ $issues->links() }}</div>
    </div>
</div>
@endsection
