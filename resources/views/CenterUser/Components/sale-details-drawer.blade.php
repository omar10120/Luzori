{{-- Shared sale information side drawer (Sales list show + Bookings Calendar) --}}
<style>
    #saleDetailsOffcanvas.lz-sale-drawer {
        position: fixed !important;
        top: 0 !important;
        right: 0 !important;
        left: auto !important;
        width: min(400px, 92vw) !important;
        height: 100vh !important;
        max-width: 100vw !important;
        border: 0 !important;
        z-index: 11000 !important;
        background: #fff !important;
        box-shadow: -8px 0 28px rgba(0, 43, 38, 0.18);
        transform: translateX(100%) !important;
        visibility: visible !important;
        transition: transform 0.25s ease !important;
    }
    html[dir="rtl"] #saleDetailsOffcanvas.lz-sale-drawer {
        right: auto !important;
        left: 0 !important;
        transform: translateX(-100%) !important;
        box-shadow: 8px 0 28px rgba(0, 43, 38, 0.18);
    }
    #saleDetailsOffcanvas.lz-sale-drawer.show,
    html[dir="rtl"] #saleDetailsOffcanvas.lz-sale-drawer.show {
        transform: translateX(0) !important;
    }
    .lz-sale-drawer-backdrop {
        position: fixed !important;
        inset: 0 !important;
        z-index: 10990 !important;
        background: rgba(0, 20, 18, 0.35) !important;
    }
    #saleDetailsOffcanvas .offcanvas-header {
        border-bottom: 1px solid #efe6d8;
        padding: 1rem 1.15rem;
        background: #fdfaf6;
    }
    #saleDetailsOffcanvas .offcanvas-title {
        color: #002b26;
        font-weight: 700;
        font-size: 1.05rem;
    }
    #saleDetailsOffcanvas .offcanvas-body {
        padding: 0;
        display: flex;
        flex-direction: column;
        background: #fff;
        height: calc(100vh - 58px);
        overflow: hidden;
    }
    .lz-sale-drawer-scroll {
        flex: 1 1 auto;
        overflow-y: auto;
        padding: 1.1rem 1.15rem 0.5rem;
    }
    .lz-sale-drawer-footer {
        flex: 0 0 auto;
        padding: 0.85rem 1.15rem 1.1rem;
        border-top: 1px solid #efe6d8;
        background: #fdfaf6;
    }
    .lz-sale-drawer-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 1rem;
    }
    .lz-sale-drawer-ref {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        color: #002b26;
        font-weight: 700;
        font-size: 0.98rem;
        line-height: 1.3;
    }
    .lz-sale-drawer-ref i { color: #9a6923; font-size: 1.15rem; }
    .lz-sale-drawer-status {
        border-radius: 999px;
        font-weight: 700;
        font-size: 0.72rem;
        padding: 0.28rem 0.7rem;
        white-space: nowrap;
    }
    .lz-sale-drawer-status.is-success { background: #e6f3ee; color: #1a6b5a; }
    .lz-sale-drawer-status.is-warning { background: #fff4df; color: #9a6923; }
    .lz-sale-drawer-status.is-danger { background: #fde8e8; color: #b42318; }
    .lz-sale-drawer-status.is-secondary { background: #eef3f2; color: #4a5c58; }
    .lz-sale-drawer-meta {
        list-style: none;
        margin: 0 0 1.15rem;
        padding: 0;
    }
    .lz-sale-drawer-meta li {
        display: flex;
        align-items: flex-start;
        gap: 0.65rem;
        padding: 0.45rem 0;
        border-bottom: 1px solid #f3ebe0;
        font-size: 0.86rem;
        color: #002b26;
    }
    .lz-sale-drawer-meta li:last-child { border-bottom: 0; }
    .lz-sale-drawer-meta i {
        color: #9a6923;
        font-size: 1.05rem;
        margin-top: 0.1rem;
        flex: 0 0 auto;
    }
    .lz-sale-drawer-meta .lz-meta-label {
        display: block;
        font-size: 0.72rem;
        font-weight: 600;
        color: #7a6a55;
        margin-bottom: 0.1rem;
    }
    .lz-sale-drawer-meta .lz-meta-value {
        font-weight: 600;
        word-break: break-word;
    }
    .lz-sale-drawer-section {
        padding: 0.85rem 0;
        border-top: 1px solid #efe6d8;
        scroll-margin-top: 0.75rem;
    }
    .lz-sale-drawer-section.is-focus {
        outline: 1px solid rgba(197, 160, 112, 0.55);
        background: #faf7f2;
        border-radius: 12px;
        padding: 0.75rem 0.7rem;
        margin-top: 0.35rem;
    }
    .lz-sale-drawer-section-title {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.45rem;
        font-size: 0.84rem;
        font-weight: 700;
        color: #002b26;
        margin-bottom: 0.55rem;
    }
    .lz-sale-drawer-section-title i { color: #9a6923; }
    .lz-drawer-section-list .table-responsive {
        margin: 0;
        border-radius: 10px;
        border: 1px solid #efe6d8;
        background: #faf7f2;
    }
    .lz-drawer-section-list .table {
        margin: 0;
        font-size: 0.78rem;
    }
    .lz-drawer-section-list .table th {
        color: #7a6a55;
        font-weight: 700;
        font-size: 0.68rem;
        text-transform: uppercase;
        white-space: nowrap;
        background: #f3ebe0;
        border-color: #efe6d8;
        padding: 0.45rem 0.5rem;
    }
    .lz-drawer-section-list .table td {
        color: #002b26;
        border-color: #efe6d8;
        vertical-align: middle;
        padding: 0.5rem;
        font-size: 0.78rem;
    }
    .lz-sale-drawer-item {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 0.35rem 0;
        font-size: 0.84rem;
        color: #2a3d39;
    }
    .lz-sale-drawer-item .lz-item-name { font-weight: 600; }
    .lz-sale-drawer-item .lz-item-price {
        white-space: nowrap;
        font-weight: 600;
        color: #0a3a34;
        font-size: 0.8rem;
    }
    .lz-sale-drawer-empty {
        font-size: 0.82rem;
        color: #9a8a75;
    }
    .lz-sale-drawer-notes {
        font-size: 0.84rem;
        color: #2a3d39;
        line-height: 1.45;
        white-space: pre-wrap;
    }
    .lz-sale-drawer-full-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        width: 100%;
        border: 1px solid #c5a070;
        background: #fff;
        color: #002b26;
        border-radius: 10px;
        padding: 0.65rem 1rem;
        font-weight: 700;
        font-size: 0.88rem;
        text-decoration: none;
    }
    .lz-sale-drawer-full-btn:hover {
        background: #f3ebe0;
        border-color: #9a6923;
        color: #002b26;
    }
    .lz-sale-status-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-top: 0.65rem;
    }
    .lz-sale-status-actions .btn {
        font-size: 0.78rem;
        font-weight: 700;
    }
</style>

<div class="lz-sale-drawer" tabindex="-1" id="saleDetailsOffcanvas" aria-labelledby="saleDetailsOffcanvasLabel" aria-hidden="true">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="saleDetailsOffcanvasLabel">{{ __('field.sale_information') }}</h5>
        <button type="button" class="btn-close" id="saleDetailsCloseBtn" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        <div class="lz-sale-drawer-scroll" id="saleDetailsOffcanvasBody"></div>
        <div class="lz-sale-drawer-footer">
            <a href="#" class="lz-sale-drawer-full-btn" id="saleDetailsFullLink" target="_blank" rel="noopener">
                <i class="ti ti-external-link"></i>
                <span>{{ __('general.show') }}</span>
            </a>
        </div>
    </div>
</div>

<script>
(function () {
    if (window.lzOpenSalePanelData) return;

    var offcanvasEl = document.getElementById('saleDetailsOffcanvas');
    var bodyEl = document.getElementById('saleDetailsOffcanvasBody');
    var fullLink = document.getElementById('saleDetailsFullLink');
    if (!offcanvasEl || !bodyEl) return;

    var labels = {
        branch: @json(__('field.branch')),
        client: @json(__('field.client')),
        phone: @json(__('field.phone')),
        payment: @json(__('field.payment_method')),
        createdAt: @json(__('field.created_at')),
        services: @json(__('field.services') . ' (' . __('locale.bookings') . ')'),
        packages: @json(__('field.packages')),
        products: @json(__('locale.products')),
        coupons: @json(__('field.coupons')),
        notes: @json(__('field.notes')),
        empty: '—',
        service: @json(__('field.service')),
        employee: @json(__('field.employee')),
        date: @json(__('field.date')),
        time: @json(__('field.time')),
        price: @json(__('field.price')),
        product: @json(__('field.product')),
        package: @json(__('field.package')),
        code: @json(__('field.code')),
        amount: @json(__('field.amount')),
        type: @json(__('field.type')),
        tip: @json(__('field.tip')),
        subtotal: @json(__('field.subtotal')),
        tax: @json(__('field.vat') . ' (5%)'),
        total: @json(__('field.total')),
        worker: @json(__('field.worker')),
        bookingBy: @json(__('field.booking_by')),
        status: @json(__('field.status')),
        finance: @json(__('field.financial_summary')),
        saleTitle: @json(__('field.sale_information')),
        showFallback: @json(url('/center_user/sales/show')),
        updateStatus: @json(__('field.booking_status') ?? __('field.status')),
        confirm: @json(__('general.confirm')),
        reject: @json(__('general.reject')),
        sureEdit: @json(__('admin.sure_edit')),
        yes: @json(__('general.yes')),
        cancel: @json(__('general.cancel')),
        success: @json(__('general.success')),
        error: @json(__('general.error')),
        errorOccurred: @json(__('general.error_occurred')),
        csrf: @json(csrf_token())
    };

    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function metaRow(icon, label, value) {
        return '<li><i class="ti ' + icon + '"></i><div>' +
            '<span class="lz-meta-label">' + esc(label) + '</span>' +
            '<span class="lz-meta-value">' + esc(value || labels.empty) + '</span></div></li>';
    }

    function section(icon, title, innerHtml, sectionKey) {
        var keyAttr = sectionKey ? (' data-lz-section="' + esc(sectionKey) + '"') : '';
        return '<div class="lz-sale-drawer-section"' + keyAttr + '>' +
            '<div class="lz-sale-drawer-section-title"><i class="ti ' + icon + '"></i><span>' + esc(title) + '</span></div>' +
            '<div class="lz-drawer-section-list">' + innerHtml + '</div></div>';
    }

    function tableHtml(headers, rows) {
        var h = '<div class="table-responsive"><table class="table table-sm mb-0"><thead><tr>';
        headers.forEach(function (th) { h += '<th>' + esc(th) + '</th>'; });
        h += '</tr></thead><tbody>';
        rows.forEach(function (row) {
            h += '<tr>';
            row.forEach(function (cell) { h += '<td>' + esc(cell || '—') + '</td>'; });
            h += '</tr>';
        });
        h += '</tbody></table></div>';
        return h;
    }

    function sectionDetailsTable(sectionKey, items) {
        var headers = [];
        var rows = [];
        if (sectionKey === 'bookings') {
            headers = [labels.service, labels.employee, labels.date, labels.time, labels.price, labels.tip, labels.status];
            rows = (items || []).map(function (d) {
                var svc = d.service || labels.empty;
                if (d.is_free) svc += ' *';
                return [svc, d.worker, d.date, d.time, d.price, d.tip || labels.empty, d.status || labels.empty];
            });
        } else if (sectionKey === 'products') {
            headers = [labels.product, labels.price];
            rows = (items || []).map(function (d) { return [d.product, d.price]; });
        } else if (sectionKey === 'packages') {
            headers = [labels.package, labels.price];
            rows = (items || []).map(function (d) { return [d.package, d.price]; });
        } else if (sectionKey === 'coupons') {
            headers = [labels.code, labels.amount, labels.type, labels.client];
            rows = (items || []).map(function (d) { return [d.code, d.amount, d.type, d.user]; });
        }
        return rows.length ? tableHtml(headers, rows) : '<div class="lz-sale-drawer-empty">' + labels.empty + '</div>';
    }

    function pendingBookingIds(data) {
        var seen = {};
        var ids = [];
        (data.bookings || []).forEach(function (b) {
            var id = b.booking_id;
            if (!id || seen[id]) return;
            if (b.status_key === 'pending' && b.source === 'outside_booking') {
                seen[id] = true;
                ids.push(id);
            }
        });
        return ids;
    }

    function renderStatusActions(data) {
        if (!data.can_update_bookings) return '';
        var ids = pendingBookingIds(data);
        if (!ids.length || !data.confirm_url || !data.reject_url) return '';

        var html = '<div class="lz-sale-status-actions">';
        ids.forEach(function (bookingId) {
            html += '<button type="button" class="btn btn-success btn-sm lz-booking-confirm-btn" data-url="' + esc(data.confirm_url) + '" data-id="' + bookingId + '">'
                + '<i class="ti ti-check me-1"></i>' + esc(labels.confirm) + '</button>';
            html += '<button type="button" class="btn btn-danger btn-sm lz-booking-reject-btn" data-url="' + esc(data.reject_url) + '" data-id="' + bookingId + '">'
                + '<i class="ti ti-x me-1"></i>' + esc(labels.reject) + '</button>';
        });
        html += '</div>';
        return html;
    }

    function bookingStatusAction(url, id) {
        if (!url || !id) return;
        var run = function () {
            var body = new URLSearchParams();
            body.set('id', id);
            body.set('_token', labels.csrf);
            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': labels.csrf
                },
                credentials: 'same-origin',
                body: body.toString()
            }).then(function (res) {
                return res.json().then(function (json) {
                    return { ok: res.ok, json: json };
                }).catch(function () {
                    return { ok: res.ok, json: {} };
                });
            }).then(function (result) {
                if (!result.ok) {
                    throw new Error((result.json && result.json.message) || labels.errorOccurred);
                }
                if (window.Swal) {
                    Swal.fire({ title: labels.success, icon: 'success', timer: 2000, showConfirmButton: false });
                }
                closeSidePanel();
                if (typeof window.lzOnBookingStatusChanged === 'function') {
                    window.lzOnBookingStatusChanged();
                } else if (window.jQuery && jQuery.fn.dataTable) {
                    try { jQuery('.table').DataTable().ajax.reload(null, false); } catch (e) {}
                }
            }).catch(function (err) {
                if (window.Swal) {
                    Swal.fire({ title: labels.error, text: err.message || labels.errorOccurred, icon: 'error' });
                } else {
                    alert(err.message || labels.errorOccurred);
                }
            });
        };

        if (window.Swal) {
            Swal.fire({
                title: labels.sureEdit,
                icon: 'warning',
                showDenyButton: true,
                confirmButtonText: labels.yes,
                denyButtonText: labels.cancel
            }).then(function (result) {
                if (result.isConfirmed) run();
            });
        } else if (window.confirm(labels.sureEdit)) {
            run();
        }
    }

    function ensureDrawerOnBody() {
        if (offcanvasEl.parentElement !== document.body) {
            document.body.appendChild(offcanvasEl);
        }
        offcanvasEl.classList.add('lz-sale-drawer');
    }

    function closeSidePanel() {
        offcanvasEl.classList.remove('show');
        offcanvasEl.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
        document.querySelectorAll('.lz-sale-drawer-backdrop').forEach(function (b) { b.remove(); });
    }

    function openSidePanel(data, options) {
        if (!data || !bodyEl) return;
        options = options || {};
        ensureDrawerOnBody();

        var titleEl = document.getElementById('saleDetailsOffcanvasLabel');
        if (titleEl) titleEl.textContent = options.title || labels.saleTitle;

        var tone = data.status_tone || 'secondary';
        var tipLabel = data.tip_label || labels.tip;
        var html = '';
        html += '<div class="lz-sale-drawer-head">';
        html += '<div class="lz-sale-drawer-ref"><i class="ti ti-receipt"></i><span>' + esc(data.ref || ('#' + data.id)) + '</span></div>';
        if (data.status_label && data.status_label !== '-') {
            html += '<span class="lz-sale-drawer-status is-' + esc(tone) + '">' + esc(data.status_label) + '</span>';
        }
        html += '</div>';

        html += '<ul class="lz-sale-drawer-meta">';
        html += metaRow('ti-building-store', labels.branch, data.branch);
        html += metaRow('ti-user', labels.client, data.client);
        html += metaRow('ti-phone', labels.phone, data.phone);
        html += metaRow('ti-user-star', labels.worker, data.worker);
        html += metaRow('ti-user-check', labels.bookingBy, data.booking_by);
        html += metaRow('ti-credit-card', labels.payment, data.payment);
        html += metaRow('ti-clock', labels.createdAt, data.created_at);
        if (data.status_label && data.status_label !== '-') {
            html += metaRow('ti-flag', labels.status, data.status_label);
        }
        if (data.booking_employees && data.booking_employees.length) {
            html += metaRow('ti-users', labels.employee, data.booking_employees.join(', '));
        }
        html += '</ul>';

        var financeHtml = '';
        financeHtml += '<div class="lz-sale-drawer-item"><div><span class="lz-item-name">' + esc(labels.subtotal) + '</span></div><span class="lz-item-price">' + esc(data.subtotal || labels.empty) + '</span></div>';
        financeHtml += '<div class="lz-sale-drawer-item"><div><span class="lz-item-name">' + esc(labels.tax) + '</span></div><span class="lz-item-price">' + esc(data.tax || labels.empty) + '</span></div>';
        financeHtml += '<div class="lz-sale-drawer-item"><div><span class="lz-item-name">' + esc(tipLabel) + '</span></div><span class="lz-item-price">' + esc(data.tip || labels.empty) + '</span></div>';
        financeHtml += '<div class="lz-sale-drawer-item"><div><span class="lz-item-name">' + esc(labels.total) + '</span></div><span class="lz-item-price" style="font-weight:800;color:#002b26;">' + esc(data.total || labels.empty) + '</span></div>';
        html += section('ti-report-money', labels.finance, financeHtml, 'finance');

        var bookingsHtml = sectionDetailsTable('bookings', data.bookings) + renderStatusActions(data);
        html += section('ti-scissors', labels.services, bookingsHtml, 'bookings');
        html += section('ti-package', labels.packages, sectionDetailsTable('packages', data.packages), 'packages');
        html += section('ti-shopping-bag', labels.products, sectionDetailsTable('products', data.products), 'products');
        html += section('ti-ticket', labels.coupons, sectionDetailsTable('coupons', data.coupons), 'coupons');

        var notesHtml = data.notes
            ? '<div class="lz-sale-drawer-notes">' + esc(data.notes) + '</div>'
            : '<div class="lz-sale-drawer-empty">' + labels.empty + '</div>';
        html += section('ti-notes', labels.notes, notesHtml, 'notes');

        bodyEl.innerHTML = html;

        if (options.focusSection) {
            var focusEl = bodyEl.querySelector('[data-lz-section="' + options.focusSection + '"]');
            if (focusEl) {
                focusEl.classList.add('is-focus');
                setTimeout(function () {
                    focusEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 40);
            }
        }

        if (fullLink) {
            var saleId = data.id || '';
            var showUrl = data.show_url || (saleId ? (labels.showFallback + '/' + saleId) : '#');
            fullLink.href = showUrl !== '#' ? showUrl : '#';
            fullLink.style.display = saleId ? '' : 'none';
        }

        offcanvasEl.classList.add('show');
        offcanvasEl.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
        if (!document.querySelector('.lz-sale-drawer-backdrop')) {
            var backdrop = document.createElement('div');
            backdrop.className = 'lz-sale-drawer-backdrop';
            backdrop.addEventListener('click', closeSidePanel);
            document.body.appendChild(backdrop);
        }
    }

    var closeBtn = document.getElementById('saleDetailsCloseBtn');
    if (closeBtn) closeBtn.addEventListener('click', closeSidePanel);

    document.addEventListener('click', function (e) {
        var btn = e.target && e.target.closest
            ? e.target.closest('.lz-booking-confirm-btn, .lz-booking-reject-btn')
            : null;
        if (!btn) return;
        e.preventDefault();
        e.stopPropagation();
        bookingStatusAction(btn.getAttribute('data-url'), btn.getAttribute('data-id'));
    });

    window.lzOpenSalePanelData = openSidePanel;
    window.lzCloseSalePanel = closeSidePanel;
    window.lzBookingStatusAction = bookingStatusAction;
    ensureDrawerOnBody();
})();
</script>
