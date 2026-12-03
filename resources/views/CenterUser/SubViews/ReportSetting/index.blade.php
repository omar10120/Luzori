@extends('layouts/layoutMaster')

@section('title', $title)

@section('vendor-style')
    @include('CenterUser.Components.settings-form-styles')
@endsection

@section('content')
    <div class="luzori-page lz-settings-page">
        @include('CenterUser.Components.breadcrumbs')

        <div class="lz-page-toolbar">
            <div class="lz-page-title-wrap">
                <div class="lz-page-icon">
                    <i class="ti ti-file-analytics"></i>
                </div>
                <h1 class="lz-page-title">{{ $title }}</h1>
            </div>
        </div>

        <form class="pt-0" id="frmSubmit">
            @csrf
            <div class="card lz-form-card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h2 class="mb-0">{{ $title }}</h2>
                        <small class="text-muted">{{ __('general.manage_report_settings') ?? 'Manage your report display settings.' }}</small>
                    </div>
                    <button type="submit" class="btn btn-luzori-primary submitFrom d-flex align-items-center gap-1">
                        <i class="ti ti-check"></i>
                        <span>{{ __('general.save') }}</span>
                    </button>
                </div>

                <div class="card-body">
                    {{-- Section: Staff Report --}}
                    <div class="lz-section-label">
                        <i class="ti ti-users"></i>
                        <span>{{ __('locale.staff_report') ?? 'Staff Report' }}</span>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Column Name</th>
                                    <th>Show / Hide</th>
                                    <th>Percentage Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Price Percentage</td>
                                    <td>
                                        <div class="form-check form-switch">
                                            <input type="hidden" name="staff_show_price_percentage" value="0">
                                            <input class="form-check-input" type="checkbox" name="staff_show_price_percentage" value="1" {{ $item->staff_show_price_percentage ? 'checked' : '' }}>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="input-group" style="max-width: 150px;">
                                            <input type="number" step="0.01" class="form-control" name="staff_price_percentage" value="{{ $item->staff_price_percentage ?? 5 }}">
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Total Tips</td>
                                    <td>
                                        <div class="form-check form-switch">
                                            <input type="hidden" name="staff_show_total_tips" value="0">
                                            <input class="form-check-input" type="checkbox" name="staff_show_total_tips" value="1" {{ $item->staff_show_total_tips ? 'checked' : '' }}>
                                        </div>
                                    </td>
                                    <td>-</td>
                                </tr>
                                <tr>
                                    <td>Tips Percentage</td>
                                    <td>
                                        <div class="form-check form-switch">
                                            <input type="hidden" name="staff_show_tips_percentage" value="0">
                                            <input class="form-check-input" type="checkbox" name="staff_show_tips_percentage" value="1" {{ $item->staff_show_tips_percentage ? 'checked' : '' }}>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="input-group" style="max-width: 150px;">
                                            <input type="number" step="0.01" class="form-control" name="staff_tips_percentage" value="{{ $item->staff_tips_percentage ?? 7.5 }}">
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                                        {{-- Section: Tips Report --}}
                    <div class="lz-section-label mt-4">
                        <i class="ti ti-coin"></i>
                        <span>{{ __('locale.tips_report') ?? 'Tips Report' }}</span>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Column Name</th>
                                    <th>Show / Hide</th>
                                    <th>Percentage Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Total Tips Row</td>
                                    <td>
                                        <div class="form-check form-switch">
                                            <input type="hidden" name="tips_show_total" value="0">
                                            <input class="form-check-input" type="checkbox" name="tips_show_total" value="1" {{ $item->tips_show_total ? 'checked' : '' }}>
                                        </div>
                                    </td>
                                    <td>-</td>
                                </tr>
                                <tr>
                                    <td>Tips Percentage Row</td>
                                    <td>
                                        <div class="form-check form-switch">
                                            <input type="hidden" name="tips_show_percentage" value="0">
                                            <input class="form-check-input" type="checkbox" name="tips_show_percentage" value="1" {{ $item->tips_show_percentage ? 'checked' : '' }}>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="input-group" style="max-width: 150px;">
                                            <input type="number" step="0.01" class="form-control" name="tips_percentage" value="{{ $item->tips_percentage ?? 7.5 }}">
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection

@section('page-script')
    <script>
        (function() {
            const form = document.getElementById('frmSubmit');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

            form.addEventListener('submit', function(event) {
                event.preventDefault();
                const button = form.querySelector('.submitFrom');
                button.disabled = true;

                const formData = new FormData(form);

                fetch(@json($requestUrl), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: formData
                })
                .then(function(result) { return result.json().then(function(data) { return { result: result, data: data }; }); })
                .then(function(response) {
                    if (!response.result.ok) {
                        const errors = response.data?.errors;
                        if (errors) {
                            const first = Object.values(errors)[0];
                            throw new Error(Array.isArray(first) ? first[0] : first);
                        }
                        throw new Error(response.data.message || 'Unable to save settings.');
                    }
                    
                    if (typeof toastr !== 'undefined') {
                        toastr.success('{{ __('admin.operation_done_successfully') }}');
                    }
                    
                    setTimeout(function() {
                        window.location.href = response.data.data || '{{ route("center_user.report_settings.index") }}';
                    }, 500);
                })
                .catch(function(error) {
                    if (typeof toastr !== 'undefined') toastr.error(error.message);
                })
                .finally(function() { button.disabled = false; });
            });
        })();
    </script>
@endsection