@extends('layouts/layoutMaster')

@section('title', __('locale.bookings_calendar'))

@section('vendor-style')
    @include('CenterUser.Components.report-page-styles')
    <style>
        .bc-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: .75rem;
            align-items: end;
            margin-bottom: 1rem;
        }
        .bc-toolbar .bc-nav-group {
            display: flex;
            align-items: center;
            gap: .35rem;
        }
        .bc-worker-filter {
            position: relative;
            min-width: 14rem;
        }
        .bc-worker-btn {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .5rem;
            text-align: start;
        }
        .bc-worker-menu {
            position: absolute;
            inset-inline-start: 0;
            top: calc(100% + .35rem);
            z-index: 50;
            width: min(320px, 90vw);
            background: #fff;
            border: 1px solid rgba(67, 89, 113, .16);
            border-radius: .5rem;
            box-shadow: 0 8px 24px rgba(67, 89, 113, .12);
            padding: .65rem;
            display: none;
        }
        .bc-worker-menu.is-open { display: block; }
        .bc-worker-menu .bc-worker-search {
            margin-bottom: .5rem;
        }
        .bc-worker-list {
            max-height: 260px;
            overflow: auto;
            margin: 0;
            padding: 0;
            list-style: none;
        }
        .bc-worker-list li {
            display: flex;
            align-items: center;
            gap: .55rem;
            padding: .35rem .25rem;
            border-radius: .35rem;
        }
        .bc-worker-list li:hover { background: #f5f5f9; }
        .bc-worker-list .bc-mini-avatar {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #e7e7ff;
            color: #696cff;
            font-size: .65rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            object-fit: cover;
            flex-shrink: 0;
        }
        
        /* ── CALENDAR LAYOUT ── */
        .bc-shell {
            position: relative;
            border: 1px solid rgba(67, 89, 113, .12);
            border-radius: .5rem;
            background: #fff;
            /* Allow horizontal scroll, hide vertical scroll */
            overflow-x: auto;
            overflow-y: hidden; 
        }
        .bc-scroll {
            overflow: visible;
        }
        .bc-grid {
            display: grid;
            grid-template-columns: 72px repeat(var(--bc-cols, 1), minmax(160px, 1fr));
            /* This ensures the grid stretches past 100% width if there are many workers */
            min-width: max-content; 
            align-items: stretch;
        }
        .bc-corner,
        .bc-worker-head {
            position: sticky;
            top: 0; /* Sticks to the top of the page */
            z-index: 10;
            background: #f8f9fb;
            border-bottom: 1px solid rgba(67, 89, 113, .12);
            border-inline-end: 1px solid rgba(67, 89, 113, .08);
            padding: .65rem .5rem;
            text-align: center;
        }
        .bc-corner {
            inset-inline-start: 0;
            z-index: 12;
        }
        .bc-worker-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto .35rem;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e7e7ff;
            color: #696cff;
            font-weight: 600;
            font-size: .75rem;
        }
        .bc-worker-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }
        .bc-worker-name {
            font-size: .78rem;
            font-weight: 600;
            line-height: 1.2;
            margin: 0;
        }
        .bc-worker-meta {
            font-size: .65rem;
            color: #a1acb8;
        }
        .bc-body {
            position: relative;
            grid-column: 1 / -1;
            display: grid;
            grid-template-columns: 72px repeat(var(--bc-cols, 1), minmax(160px, 1fr));
        }
        .bc-hours {
            position: absolute;
            inset: 0;
            pointer-events: none;
            z-index: 0;
        }
        .bc-hour-line {
            position: absolute;
            inset-inline-start: 72px;
            inset-inline-end: 0;
            border-top: 1px solid rgba(67, 89, 113, .1);
        }
        .bc-hour-line.is-half {
            border-top-style: dashed;
            border-top-color: rgba(67, 89, 113, .06);
        }
        .bc-time-label {
            position: absolute;
            inset-inline-start: 0;
            width: 72px;
            transform: translateY(-50%);
            font-size: .72rem;
            color: #697a8d;
            padding-inline: .4rem;
            text-align: end;
            background: #fff;
            z-index: 5;
            font-weight: 600;
        }
        .bc-col {
            position: relative;
            border-inline-end: 1px solid rgba(67, 89, 113, .08);
            min-height: var(--bc-height, 600px);
            z-index: 1;
        }
        .bc-event {
            position: absolute;
            box-sizing: border-box;
            border-radius: .4rem;
            padding: .3rem .4rem;
            overflow: hidden;
            cursor: pointer;
            border: 1px solid transparent;
            box-shadow: 0 1px 2px rgba(0,0,0,.04);
            z-index: 2;
        }
        .bc-event:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,.1);
            z-index: 3;
        }
        .bc-event.is-confirmed {
            background: #e8f7ef;
            border-color: #71dd37;
            color: #224b2d;
        }
        .bc-event.is-pending {
            background: #fff3e0;
            border-color: #ffab00;
            color: #7a4f01;
        }
        .bc-event.is-cancelled,
        .bc-event.is-rejected {
            background: #f1f1f2;
            border-color: #a1acb8;
            color: #697a8d;
            opacity: .85;
        }
        .bc-event-time {
            font-size: .68rem;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .bc-event-customer {
            font-size: .75rem;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .bc-event-service {
            font-size: .68rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .bc-event-actions {
            display: flex;
            gap: .25rem;
            margin-top: .25rem;
        }
        .bc-event-actions .btn {
            padding: .1rem .35rem;
            font-size: .65rem;
            line-height: 1.2;
        }
        .bc-empty {
            padding: 3rem 1rem;
            text-align: center;
            color: #a1acb8;
        }
        .bc-loading {
            position: absolute;
            inset: 0;
            background: rgba(255,255,255,.65);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 20;
        }
        .bc-legend {
            display: flex;
            flex-wrap: wrap;
            gap: .75rem;
            font-size: .75rem;
            color: #697a8d;
            margin-top: .75rem;
        }
        .bc-legend span::before {
            content: '';
            display: inline-block;
            width: .7rem;
            height: .7rem;
            border-radius: .2rem;
            margin-inline-end: .35rem;
            vertical-align: -1px;
            border: 1px solid transparent;
        }
        .bc-legend .lg-confirmed::before { background: #e8f7ef; border-color: #71dd37; }
        .bc-legend .lg-pending::before { background: #fff3e0; border-color: #ffab00; }
        .bc-legend .lg-cancelled::before { background: #f1f1f2; border-color: #a1acb8; }

        @media (max-width: 767.98px) {
            .bc-grid,
            .bc-body {
                grid-template-columns: 56px repeat(var(--bc-cols, 1), minmax(140px, 1fr));
                min-width: max(100%, calc(56px + var(--bc-cols, 1) * 140px));
            }
            .bc-time-label,
            .bc-corner { width: 56px; }
            .bc-hour-line { inset-inline-start: 56px; }
        }
    </style>
@endsection

@section('content')
    <div class="luzori-page lz-report-page">
        <div class="card lz-form-card">
            <div class="card-body">
                <div class="bc-toolbar" id="bcToolbar">
                    <div class="bc-nav-group">
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="bcToday">{{ __('field.today') }}</button>
                        <button type="button" class="btn btn-sm btn-icon btn-outline-secondary" id="bcPrev" aria-label="Previous day">
                            <i class="ti ti-chevron-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }}"></i>
                        </button>
                        <input type="date" class="form-control form-control-sm" id="bcDate" value="{{ $selected_date }}" style="width: 10.5rem;">
                        <button type="button" class="btn btn-sm btn-icon btn-outline-secondary" id="bcNext" aria-label="Next day">
                            <i class="ti ti-chevron-{{ app()->getLocale() === 'ar' ? 'left' : 'right' }}"></i>
                        </button>
                    </div>

                    <div style="min-width: 12rem;">
                        <label class="lz-field-label">{{ __('field.branch') }}</label>
                        <select class="form-select form-select-sm" id="bcBranch" @disabled(!$isMain)>
                            @if ($isMain)
                                <option value="">{{ __('field.all_branches') }}</option>
                            @endif
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected((int) $selected_branch === (int) $branch->id)>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="bc-worker-filter">
                        <label class="lz-field-label">{{ __('field.workers_filter') }}</label>
                        <button type="button" class="btn btn-sm btn-outline-secondary bc-worker-btn" id="bcWorkerBtn">
                            <span id="bcWorkerBtnLabel">{{ __('field.all_workers') }}</span>
                            <i class="ti ti-chevron-down"></i>
                        </button>
                        <div class="bc-worker-menu" id="bcWorkerMenu" hidden>
                            <input type="search" class="form-control form-control-sm bc-worker-search" id="bcWorkerSearch" placeholder="{{ __('field.search_workers') }}">
                            <label class="d-flex align-items-center gap-2 px-1 py-1 mb-1">
                                <input type="checkbox" class="form-check-input m-0" id="bcWorkerAll" checked>
                                <span>{{ __('field.all_workers') }}</span>
                            </label>
                            <ul class="bc-worker-list" id="bcWorkerList"></ul>
                        </div>
                    </div>

                    <div class="form-check mb-1">
                        <input class="form-check-input" type="checkbox" id="bcIncludeCancelled">
                        <label class="form-check-label" for="bcIncludeCancelled">{{ __('field.include_cancelled') }}</label>
                    </div>

                    <div class="ms-auto">
                        <button type="button" class="btn btn-sm btn-luzori-beige" id="bcRefresh">
                            <i class="ti ti-refresh me-1"></i>{{ __('field.day_view') }}
                        </button>
                    </div>
                </div>

                <div class="bc-shell" id="bcShell">
                    <div class="bc-loading d-none" id="bcLoading">
                        <div class="text-muted">
                            <div class="spinner-border spinner-border-sm me-2" role="status"></div>
                            {{ __('field.calendar_loading') }}
                        </div>
                    </div>
                    <div class="bc-scroll" id="bcScroll">
                        <div class="bc-empty" id="bcEmpty">{{ __('field.no_appointments') }}</div>
                        <div class="bc-grid d-none" id="bcGrid"></div>
                    </div>
                </div>

                <div class="bc-legend">
                    <span class="lg-confirmed">{{ __('field.booking_status_confirmed') }}</span>
                    <span class="lg-pending">{{ __('field.booking_status_pending') }}</span>
                    <span class="lg-cancelled">{{ __('field.booking_status_cancelled') }}</span>
                </div>
            </div>
        </div>
    </div>

    @include('CenterUser.Components.sale-details-drawer')
@endsection

@section('page-script')
<script>
(function () {
    const cfg = {
        eventsUrl: @json($eventsUrl),
        workersUrl: @json($workersUrl),
        detailUrlTemplate: @json($detailUrlTemplate),
        salePanelUrlTemplate: @json($salePanelUrlTemplate),
        pxPerMinute: {{ (float) $pxPerMinute }},
        initialWorkers: @json($initialWorkers ?? []),
        canUpdateBookings: @json((bool) ($canUpdateBookings ?? false)),
        confirmUrl: @json($confirmUrl ?? ''),
        rejectUrl: @json($rejectUrl ?? ''),
        labels: {
            noAppointments: @json(__('field.no_appointments')),
            archived: @json(__('field.archived_worker')),
            allWorkers: @json(__('field.all_workers')),
            selectedWorkers: @json(__('field.selected_workers')),
            loadingError: @json(__('field.no_data_found')),
            confirm: @json(__('general.confirm')),
            reject: @json(__('general.reject')),
        }
    };

    const elDate = document.getElementById('bcDate');
    const elBranch = document.getElementById('bcBranch');
    const elInclude = document.getElementById('bcIncludeCancelled');
    const elGrid = document.getElementById('bcGrid');
    const elEmpty = document.getElementById('bcEmpty');
    const elLoading = document.getElementById('bcLoading');
    const elWorkerBtn = document.getElementById('bcWorkerBtn');
    const elWorkerBtnLabel = document.getElementById('bcWorkerBtnLabel');
    const elWorkerMenu = document.getElementById('bcWorkerMenu');
    const elWorkerSearch = document.getElementById('bcWorkerSearch');
    const elWorkerAll = document.getElementById('bcWorkerAll');
    const elWorkerList = document.getElementById('bcWorkerList');

    let allWorkers = Array.isArray(cfg.initialWorkers) ? cfg.initialWorkers.slice() : [];
    let selectAllWorkers = true;
    let selectedWorkerIds = new Set();
    let loadSeq = 0;
    let suppressReload = false;

    function pad(n) { return String(n).padStart(2, '0'); }

    function shiftDate(days) {
        const d = new Date(elDate.value + 'T12:00:00');
        d.setDate(d.getDate() + days);
        elDate.value = d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
        reload();
    }

    function queryParams() {
        const params = new URLSearchParams();
        params.set('date', elDate.value || '');
        if (elBranch && elBranch.value) params.set('branch_id', elBranch.value);
        if (elInclude && elInclude.checked) params.set('include_cancelled', '1');
        if (!selectAllWorkers) {
            params.set('worker_ids', selectedWorkerIds.size ? Array.from(selectedWorkerIds).join(',') : '0');
        }
        return params;
    }

    function setLoading(on) {
        elLoading.classList.toggle('d-none', !on);
    }

    function updateWorkerButtonLabel() {
        if (selectAllWorkers) {
            elWorkerBtnLabel.textContent = cfg.labels.allWorkers;
            return;
        }
        if (!selectedWorkerIds.size) {
            elWorkerBtnLabel.textContent = cfg.labels.selectedWorkers + ' (0)';
            return;
        }
        elWorkerBtnLabel.textContent = cfg.labels.selectedWorkers + ' (' + selectedWorkerIds.size + ')';
    }

    function isWorkerChecked(id) {
        if (selectAllWorkers) return true;
        return selectedWorkerIds.has(String(id));
    }

    function renderWorkerFilter(workers) {
        allWorkers = workers || [];
        const q = (elWorkerSearch.value || '').trim().toLowerCase();
        elWorkerList.innerHTML = '';

        allWorkers.forEach(function (w) {
            if (q && String(w.name || '').toLowerCase().indexOf(q) === -1) return;
            const checked = isWorkerChecked(w.id);
            const li = document.createElement('li');
            const avatar = w.image
                ? '<img class="bc-mini-avatar" src="' + escapeAttr(w.image) + '" alt="">'
                : '<span class="bc-mini-avatar">' + escapeHtml(w.initials || '?') + '</span>';
            li.innerHTML =
                '<input type="checkbox" class="form-check-input m-0 bc-worker-check" data-id="' + w.id + '"' + (checked ? ' checked' : '') + '>'
                + avatar
                + '<span>' + escapeHtml(w.name) + (w.is_archived ? ' <small class="text-muted">(' + escapeHtml(cfg.labels.archived) + ')</small>' : '') + '</span>';
            elWorkerList.appendChild(li);
        });

        elWorkerAll.checked = selectAllWorkers;
        updateWorkerButtonLabel();
    }

    function minutesLabel(mins) {
        return pad(Math.floor(mins / 60)) + ':' + pad(mins % 60);
    }

    function render(data) {
        const workers = Array.isArray(data.workers) ? data.workers : [];
        const windowCfg = data.window || { open_minutes: 8 * 60, close_minutes: 22 * 60, total_minutes: 14 * 60 };
        const byWorker = data.events_by_worker || {};

        suppressReload = true;
        renderWorkerFilter(workers);
        suppressReload = false;

        if (!workers.length) {
            elGrid.classList.add('d-none');
            elGrid.innerHTML = '';
            elEmpty.classList.remove('d-none');
            elEmpty.textContent = cfg.labels.noAppointments;
            return;
        }

        elEmpty.classList.add('d-none');
        elGrid.classList.remove('d-none');
        elGrid.style.setProperty('--bc-cols', String(workers.length));

        // 👈 FIXED HEIGHT SCALING FOR PAGE SCROLL
        const px = (data.px_per_minute || cfg.pxPerMinute) * 2.0; 
        const totalMins = windowCfg.total_minutes || 840;
        const height = totalMins * px;
        
        elGrid.style.setProperty('--bc-height', height + 'px');

        let html = '<div class="bc-corner"></div>';
        workers.forEach(function (w) {
            const avatarInner = w.image
                ? '<img src="' + escapeAttr(w.image) + '" alt="">'
                : escapeHtml(w.initials || '?');
            html += '<div class="bc-worker-head">'
                + '<div class="bc-worker-avatar">' + avatarInner + '</div>'
                + '<p class="bc-worker-name">' + escapeHtml(w.name) + '</p>'
                + (w.is_archived ? '<div class="bc-worker-meta">' + escapeHtml(cfg.labels.archived) + '</div>' : '')
                + '</div>';
        });

        html += '<div class="bc-body" style="height:' + height + 'px;--bc-height:' + height + 'px">';
        html += '<div class="bc-hours">';
        for (let m = windowCfg.open_minutes; m <= windowCfg.close_minutes; m += 30) {
            const top = (m - windowCfg.open_minutes) * px;
            const isHour = m % 60 === 0;
            html += '<div class="bc-hour-line' + (isHour ? '' : ' is-half') + '" style="top:' + top + 'px"></div>';
            if (isHour) {
                html += '<div class="bc-time-label" style="top:' + top + 'px">' + minutesLabel(m) + '</div>';
            }
        }
        html += '</div>';
        html += '<div class="bc-col" style="height:' + height + 'px;grid-column:1"></div>';

        workers.forEach(function (w, idx) {
            const events = byWorker[w.id] || byWorker[String(w.id)] || [];
            html += '<div class="bc-col" style="height:' + height + 'px;grid-column:' + (idx + 2) + '">';
            events.forEach(function (ev) {
                const top = (ev.from_minutes - windowCfg.open_minutes) * px;
                const h = Math.max(24, (ev.to_minutes - ev.from_minutes) * px - 2);
                const lane = ev.lane || 0;
                const laneCount = Math.max(1, ev.lane_count || 1);
                const widthPct = 100 / laneCount;
                const leftPct = lane * widthPct;
                var actionsHtml = '';
                if (ev.can_update_status && cfg.canUpdateBookings && cfg.confirmUrl && cfg.rejectUrl && ev.booking_id) {
                    actionsHtml = '<div class="bc-event-actions">'
                        + '<button type="button" class="btn btn-success btn-xs bc-status-btn" data-action="confirm" data-booking-id="' + ev.booking_id + '" title="' + escapeAttr(cfg.labels.confirm) + '"><i class="ti ti-check"></i></button>'
                        + '<button type="button" class="btn btn-danger btn-xs bc-status-btn" data-action="reject" data-booking-id="' + ev.booking_id + '" title="' + escapeAttr(cfg.labels.reject) + '"><i class="ti ti-x"></i></button>'
                        + '</div>';
                }
                html += '<div class="bc-event is-' + (ev.status || 'confirmed') + '" data-id="' + ev.id + '"'
                    + (ev.sale_id ? (' data-sale-id="' + ev.sale_id + '"') : '')
                    + (ev.booking_id ? (' data-booking-id="' + ev.booking_id + '"') : '')
                    + ' style="top:' + top + 'px;height:' + h + 'px;'
                    + 'inset-inline-start:calc(' + leftPct + '% + 2px);'
                    + 'width:calc(' + widthPct + '% - 4px);">'
                    + '<div class="bc-event-time">' + escapeHtml(ev.from_time) + ' - ' + escapeHtml(ev.to_time) + '</div>'
                    + '<div class="bc-event-customer">' + escapeHtml(ev.customer_name) + '</div>'
                    + '<div class="bc-event-service">' + escapeHtml(ev.service_name) + '</div>'
                    + actionsHtml
                    + '</div>';
            });
            html += '</div>';
        });
        html += '</div>';
        elGrid.innerHTML = html;

        elGrid.querySelectorAll('.bc-event').forEach(function (node) {
            node.addEventListener('click', function (e) {
                if (e.target.closest('.bc-status-btn')) return;
                e.stopPropagation();
                openAppointment(this.getAttribute('data-id'), this.getAttribute('data-sale-id'));
            });
        });

        elGrid.querySelectorAll('.bc-status-btn').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var action = this.getAttribute('data-action');
                var bookingId = this.getAttribute('data-booking-id');
                var url = action === 'reject' ? cfg.rejectUrl : cfg.confirmUrl;
                if (typeof window.lzBookingStatusAction === 'function') {
                    window.lzBookingStatusAction(url, bookingId);
                }
            });
        });
    }

    function escapeHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function escapeAttr(str) {
        return escapeHtml(str).replace(/'/g, '&#39;');
    }

    async function openAppointment(detailId, saleId) {
        if (!detailId && !saleId) return;

        try {
            if (saleId && typeof window.lzOpenSalePanelData === 'function') {
                const params = queryParams();
                const url = cfg.salePanelUrlTemplate.replace('__ID__', encodeURIComponent(saleId)) + '?' + params.toString();
                const res = await fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });
                if (!res.ok) throw new Error('sale-panel');
                const json = await res.json();
                window.lzOpenSalePanelData(json.data || json, { focusSection: 'bookings' });
                return;
            }

            // Fallback: booking without sale — build a minimal panel from detail JSON
            if (!detailId || typeof window.lzOpenSalePanelData !== 'function') return;
            const params = queryParams();
            const url = cfg.detailUrlTemplate.replace('__ID__', encodeURIComponent(detailId)) + '?' + params.toString();
            const res = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                credentials: 'same-origin'
            });
            if (!res.ok) throw new Error('detail');
            const json = await res.json();
            const d = json.data || {};
            window.lzOpenSalePanelData({
                id: d.sale_id || '',
                ref: d.booking_id ? ('#' + d.booking_id) : '#',
                show_url: d.sale_url || '#',
                branch: d.branch_name || '-',
                client: d.customer_name || '-',
                phone: d.customer_mobile || '-',
                payment: '-',
                worker: d.worker_name || '-',
                booking_by: '-',
                booking_employees: d.worker_name ? [d.worker_name] : [],
                created_at: d.booking_date || '-',
                status_label: d.status || '-',
                status_tone: d.status === 'pending' ? 'warning' : (d.status === 'confirmed' ? 'success' : 'secondary'),
                subtotal: '-', tax: '-', tip: '-', tip_label: '-', total: '-',
                bookings: [{
                    booking_id: d.booking_id,
                    booking_detail_id: d.booking_detail_id || d.id,
                    service: d.service_name,
                    worker: d.worker_name,
                    date: d.booking_date,
                    time: (d.from_time || '') + ' - ' + (d.to_time || ''),
                    price: '-',
                    tip: '-',
                    status: d.status,
                    status_key: d.status,
                    source: d.booking_source || 'inside_booking'
                }],
                products: [], packages: [], coupons: [],
                notes: d.notes || '',
                can_update_bookings: !!(d.can_update_status && cfg.canUpdateBookings),
                confirm_url: cfg.confirmUrl,
                reject_url: cfg.rejectUrl
            }, { focusSection: 'bookings' });
        } catch (e) {
            console.error('openAppointment', e);
            alert(cfg.labels.loadingError);
        }
    }

    async function reload() {
        const seq = ++loadSeq;
        setLoading(true);
        try {
            const res = await fetch(cfg.eventsUrl + '?' + queryParams().toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                credentials: 'same-origin'
            });
            if (!res.ok) throw new Error('events ' + res.status);
            const data = await res.json();
            if (seq !== loadSeq) return;
            render(data);
        } catch (e) {
            if (seq !== loadSeq) return;
            if (allWorkers.length) {
                render({
                    workers: allWorkers,
                    window: { open_minutes: 8 * 60, close_minutes: 22 * 60, total_minutes: 14 * 60 },
                    events_by_worker: {},
                    px_per_minute: cfg.pxPerMinute
                });
            } else {
                elGrid.classList.add('d-none');
                elEmpty.classList.remove('d-none');
                elEmpty.textContent = cfg.labels.loadingError;
            }
        } finally {
            if (seq === loadSeq) setLoading(false);
        }
    }

    elWorkerBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        const open = !elWorkerMenu.classList.contains('is-open');
        elWorkerMenu.hidden = !open;
        elWorkerMenu.classList.toggle('is-open', open);
    });

    document.addEventListener('click', function (e) {
        if (!elWorkerMenu.contains(e.target) && e.target !== elWorkerBtn && !elWorkerBtn.contains(e.target)) {
            elWorkerMenu.classList.remove('is-open');
            elWorkerMenu.hidden = true;
        }
    });

    elWorkerSearch.addEventListener('input', function () {
        renderWorkerFilter(allWorkers);
    });

    elWorkerAll.addEventListener('change', function () {
        if (suppressReload) return;
        if (elWorkerAll.checked) {
            selectAllWorkers = true;
            selectedWorkerIds = new Set();
        } else {
            selectAllWorkers = false;
            selectedWorkerIds = new Set();
        }
        renderWorkerFilter(allWorkers);
        reload();
    });

    elWorkerList.addEventListener('change', function (e) {
        const cb = e.target.closest('.bc-worker-check');
        if (!cb || suppressReload) return;

        const checks = Array.from(elWorkerList.querySelectorAll('.bc-worker-check'));
        const checked = checks.filter(function (c) { return c.checked; }).map(function (c) { return String(c.getAttribute('data-id')); });

        if (checked.length === allWorkers.length && allWorkers.length > 0) {
            selectAllWorkers = true;
            selectedWorkerIds = new Set();
        } else {
            selectAllWorkers = false;
            selectedWorkerIds = new Set(checked);
        }
        elWorkerAll.checked = selectAllWorkers;
        updateWorkerButtonLabel();
        reload();
    });

    document.getElementById('bcToday').addEventListener('click', function () {
        const now = new Date();
        elDate.value = now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate());
        reload();
    });
    document.getElementById('bcPrev').addEventListener('click', function () { shiftDate(-1); });
    document.getElementById('bcNext').addEventListener('click', function () { shiftDate(1); });
    document.getElementById('bcRefresh').addEventListener('click', reload);
    elDate.addEventListener('change', reload);
    elBranch.addEventListener('change', function () {
        selectAllWorkers = true;
        selectedWorkerIds = new Set();
        reload();
    });
    elInclude.addEventListener('change', reload);

    window.lzOnBookingStatusChanged = function () {
        reload();
    };

    if (allWorkers.length) {
        render({
            workers: allWorkers,
            window: { open_minutes: 8 * 60, close_minutes: 22 * 60, total_minutes: 14 * 60 },
            events_by_worker: {},
            px_per_minute: cfg.pxPerMinute
        });
    }
    reload();
})();
</script>
@endsection