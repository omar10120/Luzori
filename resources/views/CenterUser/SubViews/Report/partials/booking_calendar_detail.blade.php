@php
    $statusClass = match ($detail['status'] ?? '') {
        'pending' => 'warning',
        'confirmed' => 'success',
        'cancelled' => 'secondary',
        'rejected' => 'danger',
        default => 'primary',
    };
    $statusLabel = match ($detail['status'] ?? '') {
        'pending' => __('field.booking_status_pending'),
        'confirmed' => __('field.booking_status_confirmed'),
        'cancelled' => __('field.booking_status_cancelled'),
        'rejected' => __('field.booking_status_rejected'),
        default => $detail['status'] ?? '-',
    };
@endphp

<div class="booking-cal-detail">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <span class="badge bg-label-{{ $statusClass }}">{{ $statusLabel }}</span>
        <span class="text-muted small">#{{ $detail['booking_id'] ?? '' }}</span>
    </div>

    <dl class="row mb-0">
        <dt class="col-sm-4">{{ __('field.time_range') }}</dt>
        <dd class="col-sm-8">{{ $detail['from_time'] ?? '' }} – {{ $detail['to_time'] ?? '' }}</dd>

        <dt class="col-sm-4">{{ __('field.customer_name') }}</dt>
        <dd class="col-sm-8">{{ $detail['customer_name'] ?? '-' }}</dd>

        <dt class="col-sm-4">{{ __('field.customer_phone') }}</dt>
        <dd class="col-sm-8">{{ $detail['customer_mobile'] ?: '—' }}</dd>

        <dt class="col-sm-4">{{ __('field.service') }}</dt>
        <dd class="col-sm-8">{{ $detail['service_name'] ?? '-' }}</dd>

        <dt class="col-sm-4">{{ __('locale.employee') }}</dt>
        <dd class="col-sm-8">
            {{ $detail['worker_name'] ?? '-' }}
            @if (!empty($detail['worker_archived']))
                <span class="badge bg-label-secondary ms-1">{{ __('field.archived_worker') }}</span>
            @endif
        </dd>

        <dt class="col-sm-4">{{ __('field.branch') }}</dt>
        <dd class="col-sm-8">{{ $detail['branch_name'] ?? '-' }}</dd>

        <dt class="col-sm-4">{{ __('field.booking_date_time') }}</dt>
        <dd class="col-sm-8">{{ $detail['booking_date'] ?? '-' }}</dd>

        @if (!empty($detail['notes']))
            <dt class="col-sm-4">{{ __('field.notes') }}</dt>
            <dd class="col-sm-8">{{ $detail['notes'] }}</dd>
        @endif
    </dl>

    @if (!empty($detail['sale_url']))
        <div class="mt-3">
            <a href="{{ $detail['sale_url'] }}" class="btn btn-sm btn-luzori-primary" target="_blank" rel="noopener">
                <i class="ti ti-file-invoice me-1"></i>{{ __('field.view_sale') }}
            </a>
        </div>
    @endif
</div>
