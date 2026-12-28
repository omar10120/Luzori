@extends('layouts/layoutMaster')
@section('title', $title)
@section('content')
<div class="luzori-page">
    @include('CenterUser.SubViews.Cafe.partials.alerts')
    <h1 class="lz-page-title mb-3">{{ $title }}</h1>
    <div class="card p-3 mb-4">
        <form method="post" action="{{ route('center_user.cafe.recipes.save') }}">
            @csrf
            <div class="row g-2 mb-3">
                <div class="col-md-6">
                    <select class="form-select" name="menu_item_id" required>
                        @foreach($items as $item)
                            <option value="{{ $item->id }}">{{ $item->localizedName() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <select class="form-select" name="variant_id">
                        <option value="">{{ __('field.cafe_default_recipe') }}</option>
                        @foreach($items as $item)
                            @foreach($item->variants as $variant)
                                <option value="{{ $variant->id }}">{{ $item->localizedName() }} / {{ $variant->code }}</option>
                            @endforeach
                        @endforeach
                    </select>
                </div>
            </div>
            @for($i = 0; $i < 4; $i++)
                <div class="row g-2 mb-2">
                    <div class="col-md-5">
                        <select class="form-select" name="items[{{ $i }}][product_id]">
                            <option value="">{{ __('locale.products') }}</option>
                            @foreach($products as $product)
                                <option value="{{ $product->id }}">{{ $product->translation?->name ?? $product->name }} ({{ $product->measure_unit }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3"><input class="form-control" name="items[{{ $i }}][quantity]" type="number" step="0.001" placeholder="18.500"></div>
                    <div class="col-md-3">
                        <select class="form-select" name="items[{{ $i }}][unit]">
                            @foreach($units as $unit)
                                <option value="{{ $unit->code }}">{{ $unit->code }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            @endfor
            <button class="btn btn-luzori-primary">{{ __('general.save') }}</button>
        </form>
    </div>
    <div class="card p-3 mb-4">
        <h5>{{ __('field.cafe_modifier_effects') }}</h5>
        <form method="post" action="{{ route('center_user.cafe.recipes.modifier-effects') }}">
            @csrf
            <div class="row g-2 mb-2">
                <div class="col-md-4">
                    <select class="form-select" name="modifier_id">
                        @foreach($modifiers as $modifier)
                            <option value="{{ $modifier->id }}">{{ $modifier->localizedName() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="items[0][product_id]">
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">{{ $product->translation?->name ?? $product->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2"><input class="form-control" name="items[0][quantity]" type="number" step="0.001"></div>
                <div class="col-md-1">
                    <select class="form-select" name="items[0][unit]">
                        @foreach($units as $unit)<option value="{{ $unit->code }}">{{ $unit->code }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="items[0][effect]"><option>add</option><option>remove</option><option>replace</option></select>
                </div>
            </div>
            <button class="btn btn-outline-primary">{{ __('general.save') }}</button>
        </form>
    </div>
    <div class="card">
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>{{ __('field.cafe_menu_items') }}</th><th>{{ __('field.cafe_version') }}</th><th>{{ __('field.cafe_ingredients') }}</th></tr></thead>
                <tbody>
                @foreach($recipes as $recipe)
                    <tr>
                        <td>{{ $recipe->menuItem?->localizedName() }} {{ $recipe->variant?->code }}</td>
                        <td>{{ $recipe->activeVersion?->version_no }}</td>
                        <td>
                            @foreach($recipe->activeVersion?->items ?? [] as $line)
                                {{ $line->product?->translation?->name ?? $line->product_id }} {{ $line->quantity }} {{ $line->unit }}<br>
                            @endforeach
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
