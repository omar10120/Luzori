@extends('layouts/layoutMaster')
@section('title', $title)
@section('content')
<div class="luzori-page">
    @include('CenterUser.SubViews.Cafe.partials.alerts')
    <h1 class="lz-page-title mb-3">{{ $title }}</h1>

    <div class="card mb-4 p-3">
        <h5>{{ __('field.cafe_categories') }}</h5>
        <form method="post" action="{{ route('center_user.cafe.menu.category') }}" class="row g-2">
            @csrf
            <div class="col-md-4"><input class="form-control" name="name_en" placeholder="{{ __('field.name') }} EN" required></div>
            <div class="col-md-4"><input class="form-control" name="name_ar" placeholder="{{ __('field.name') }} AR"></div>
            <div class="col-md-2"><input class="form-control" name="display_order" type="number" value="0"></div>
            <div class="col-md-2"><button class="btn btn-luzori-primary w-100">{{ __('general.add') }}</button></div>
        </form>
        <ul class="mt-3 mb-0">
            @foreach($categories as $category)
                <li>{{ $category->localizedName() }}</li>
            @endforeach
        </ul>
    </div>

    <div class="card mb-4 p-3">
        <h5>{{ __('field.cafe_menu_items') }}</h5>
        <form method="post" action="{{ route('center_user.cafe.menu.item') }}" enctype="multipart/form-data" class="row g-2">
            @csrf
            <div class="col-md-3">
                <select class="form-select" name="category_id" required>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->localizedName() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3"><input class="form-control" name="name_en" placeholder="EN" required></div>
            <div class="col-md-3"><input class="form-control" name="name_ar" placeholder="AR"></div>
            <div class="col-md-3"><input class="form-control" name="base_price" type="number" step="0.01" required></div>
            <div class="col-md-3"><input class="form-control" name="sku" placeholder="SKU"></div>
            <div class="col-md-3"><input class="form-control" type="file" name="image"></div>
            <div class="col-md-6">
                <select class="form-select" name="modifier_group_ids[]" multiple>
                    @foreach($groups as $group)
                        <option value="{{ $group->id }}">{{ $group->localizedName() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <select class="form-select" name="station_ids[]" multiple>
                    @foreach($stations as $station)
                        <option value="{{ $station->id }}">{{ $station->localizedName() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-luzori-primary w-100">{{ __('general.add') }}</button></div>
        </form>
        <div class="table-responsive mt-3">
            <table class="table">
                <thead><tr><th>{{ __('field.name') }}</th><th>{{ __('field.price') }}</th><th></th></tr></thead>
                <tbody>
                @foreach($items as $item)
                    <tr>
                        <td>{{ $item->localizedName() }}</td>
                        <td>{{ number_format($item->base_price, 2) }}</td>
                        <td>
                            <form method="post" action="{{ route('center_user.cafe.menu.variant') }}" class="d-flex gap-1">
                                @csrf
                                <input type="hidden" name="menu_item_id" value="{{ $item->id }}">
                                <select name="code" class="form-select form-select-sm"><option>small</option><option>medium</option><option>large</option></select>
                                <input class="form-control form-control-sm" name="price" type="number" step="0.01" placeholder="{{ __('field.price') }}">
                                <button class="btn btn-sm btn-outline-primary">{{ __('field.cafe_add_variant') }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mb-4 p-3">
        <h5>{{ __('field.cafe_modifiers') }}</h5>
        <form method="post" action="{{ route('center_user.cafe.menu.modifier-group') }}" class="row g-2 mb-3">
            @csrf
            <div class="col-md-3"><input class="form-control" name="name_en" placeholder="Group EN" required></div>
            <div class="col-md-3"><input class="form-control" name="name_ar" placeholder="Group AR"></div>
            <div class="col-md-2"><input class="form-control" name="min_select" type="number" value="0"></div>
            <div class="col-md-2"><input class="form-control" name="max_select" type="number" value="1"></div>
            <div class="col-md-2"><button class="btn btn-luzori-primary w-100">{{ __('general.add') }}</button></div>
        </form>
        @foreach($groups as $group)
            <div class="border rounded p-2 mb-2">
                <strong>{{ $group->localizedName() }}</strong>
                <form method="post" action="{{ route('center_user.cafe.menu.modifier') }}" class="row g-2 mt-1">
                    @csrf
                    <input type="hidden" name="group_id" value="{{ $group->id }}">
                    <div class="col-md-4"><input class="form-control" name="name_en" placeholder="Modifier EN" required></div>
                    <div class="col-md-3"><input class="form-control" name="name_ar" placeholder="AR"></div>
                    <div class="col-md-3"><input class="form-control" name="price" type="number" step="0.01" value="0"></div>
                    <div class="col-md-2"><button class="btn btn-sm btn-outline-primary w-100">{{ __('general.add') }}</button></div>
                </form>
            </div>
        @endforeach
    </div>

    <div class="card p-3">
        <h5>{{ __('field.cafe_branch_settings') }}</h5>
        <form method="post" action="{{ route('center_user.cafe.menu.branch-setting') }}" class="row g-2">
            @csrf
            <div class="col-md-3">
                <select class="form-select" name="branch_id">
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}">{{ $branch->translation?->name ?? $branch->name ?? $branch->id }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select class="form-select" name="menu_item_id">
                    @foreach($items as $item)
                        <option value="{{ $item->id }}">{{ $item->localizedName() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><input class="form-control" name="selling_price" type="number" step="0.01" placeholder="{{ __('field.price') }}"></div>
            <div class="col-md-2"><input class="form-control" name="suspended_until" type="datetime-local"></div>
            <div class="col-md-2"><button class="btn btn-luzori-primary w-100">{{ __('general.save') }}</button></div>
        </form>
    </div>
</div>
@endsection
