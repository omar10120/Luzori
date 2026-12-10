@extends('layouts/layoutMaster')

@section('title', $title)

@section('content')
    <div class="luzori-page">
        @include('CenterUser.Components.breadcrumbs', [
            'menu' => $menu,
            'menu_link' => $menu_link,
            'title' => $title,
        ])

        @if (\Session::has('success'))
            <div class="alert alert-success"><div>{!! \Session::get('success') !!}</div></div>
        @endif
        @if (\Session::has('error'))
            <div class="alert alert-danger"><div>{!! \Session::get('error') !!}</div></div>
        @endif

        <div class="lz-page-toolbar">
            <div class="lz-page-title-wrap">
                <div class="lz-page-icon"><i class="ti ti-package-off"></i></div>
                <div>
                    <h1 class="lz-page-title">{{ $title }}</h1>
                    <p class="mb-0 text-muted">
                        {{ __('field.stock_issue_' . $issue->issue_type) }}
                        ·
                        @if ($issue->source_type === 'main_stock')
                            {{ __('field.main_stock') }}
                        @else
                            {{ $issue->branch?->name }}
                        @endif
                        ·
                        {{ __('field.status_' . $issue->status) }}
                    </p>
                </div>
            </div>
            <div class="lz-page-actions">
                <a href="{{ route('center_user.stockissues.index') }}" class="btn btn-luzori-beige">{{ __('general.close') }}</a>
                @if ($issue->isDraft() && $canUpdate)
                    <a href="{{ route('center_user.stockissues.edit', ['id' => $issue->id]) }}" class="btn btn-luzori-beige">
                        <i class="ti ti-pencil me-1"></i>{{ __('general.edit') }}
                    </a>
                @endif
                @if ($issue->isDraft() && $canPost)
                    <form method="post" action="{{ route('center_user.stockissues.post', ['id' => $issue->id]) }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-luzori-primary"
                                onclick="return confirm(@json(__('field.confirm_post_stock_issue')))">
                            <i class="ti ti-check me-1"></i>{{ __('field.post') }}
                        </button>
                    </form>
                @endif
                @if ($issue->isPosted() && $canReverse)
                    <form method="post" action="{{ route('center_user.stockissues.reverse', ['id' => $issue->id]) }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger"
                                onclick="return confirm(@json(__('field.confirm_reverse_stock_issue')))">
                            <i class="ti ti-arrow-back-up me-1"></i>{{ __('field.reverse') }}
                        </button>
                    </form>
                @endif
                @if ($issue->isDraft() && auth('center_user')->user()?->can('DELETE_STOCKISSUES', 'center_api'))
                    <form method="post" action="{{ route('center_user.stockissues.destroy', ['id' => $issue->id]) }}" class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger"
                                onclick="return confirm(@json(__('admin.sure_delete')))">
                            <i class="ti ti-trash me-1"></i>{{ __('general.delete') }}
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="card lz-form-card mb-3">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <div class="text-muted small">{{ __('field.issue_number') }}</div>
                        <div class="fw-bold">{{ $issue->issue_number }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-muted small">{{ __('field.issue_date') }}</div>
                        <div class="fw-bold">{{ optional($issue->issue_date)->format('Y-m-d') }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-muted small">{{ __('field.employee') }}</div>
                        <div class="fw-bold">{{ $issue->worker?->name ?: '—' }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-muted small">{{ __('field.estimated_cost') }}</div>
                        <div class="fw-bold">{{ number_format((float) $issue->total_cost, 2) }} {{ get_currency() }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-muted small">{{ __('field.created') }}</div>
                        <div>{{ $issue->createdBy?->name ?: '—' }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-muted small">{{ __('field.posted_by') }}</div>
                        <div>{{ $issue->postedBy?->name ?: '—' }} @if($issue->posted_at) <small class="text-muted">({{ $issue->posted_at->format('Y-m-d H:i') }})</small> @endif</div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-muted small">{{ __('field.reversed_by') }}</div>
                        <div>{{ $issue->reversedBy?->name ?: '—' }} @if($issue->reversed_at) <small class="text-muted">({{ $issue->reversed_at->format('Y-m-d H:i') }})</small> @endif</div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-muted small">{{ __('field.notes') }}</div>
                        <div>{{ $issue->notes ?: '—' }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card lz-form-card mb-3">
            <div class="card-body">
                <h5 class="lz-section-title">{{ __('locale.products') }}</h5>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>{{ __('locale.products') }}</th>
                                <th>{{ __('field.quantity') }}</th>
                                <th>{{ __('field.measure') }}</th>
                                <th>{{ __('field.unit_cost') }}</th>
                                <th>{{ __('field.estimated_cost') }}</th>
                                <th>{{ __('field.reason') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($issue->items as $item)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $item->product?->name }}</div>
                                        <small class="text-muted">{{ $item->product?->primarySku?->sku }}</small>
                                    </td>
                                    <td>{{ (int) $item->quantity }}</td>
                                    <td>{{ $item->unit ?: '—' }}</td>
                                    <td>{{ number_format((float) $item->unit_cost, 2) }} {{ get_currency() }}</td>
                                    <td>{{ number_format((float) $item->line_total, 2) }} {{ get_currency() }}</td>
                                    <td>{{ $item->reason ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center">{{ __('general.no_data') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card lz-form-card">
            <div class="card-body">
                <h5 class="lz-section-title">{{ __('locale.inventorymovements') }}</h5>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>{{ __('field.created') }}</th>
                                <th>{{ __('locale.products') }}</th>
                                <th>{{ __('field.movement_type') }}</th>
                                <th>{{ __('field.quantity') }}</th>
                                <th>{{ __('field.notes') }}</th>
                                <th>{{ __('general.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($movements as $movement)
                                <tr>
                                    <td>{{ optional($movement->created_at)->format('Y-m-d H:i') }}</td>
                                    <td>{{ $movement->product?->name }}</td>
                                    <td>{{ __('field.movement_' . $movement->movement_type) }}</td>
                                    <td>{{ (int) $movement->quantity }}</td>
                                    <td>{{ $movement->notes ?: '—' }}</td>
                                    <td>
                                        <a href="{{ route('center_user.inventorymovements.show', ['productId' => $movement->product_id]) }}">
                                            {{ __('general.show') }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center">{{ __('general.no_data') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
