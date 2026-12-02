@php
    $fontFamily = App::getLocale() == 'ar' ? 'Cairo' : 'Poppins';
@endphp

{{-- Hide Google Fonts and screen styles from PDF --}}
@if(!request()->has('is_pdf'))
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&family=Poppins:wght@400;700&display=swap" rel="stylesheet">
@endif

<style>
    .daily-report-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 10px;
        font-family: '{{ $fontFamily }}', sans-serif !important;
    }

    .daily-report-table td,
    .daily-report-table th {
        vertical-align: top;
    }

    .daily-report-table strong {
        font-weight: 300;
        font-size: 12px;
    }

    @if(!request()->has('is_pdf'))
    /* Apply web-only styles (ignored by PDF) */
    @media screen {
        .table-responsive {
            font-size: 12px;
            overflow-x: auto; /* Enables horizontal scroll */
        }

        /* ── Sticky Top Row (Headers) ── */
        .table-responsive table thead th {
            position: sticky;
            top: 0;
            background-color: #f8f9fa; /* Light background to cover content */
            z-index: 2;
            box-shadow: 0 2px 2px -1px rgba(0, 0, 0, 0.15);
        }

        /* ── Sticky Top-Left Corner (Date Header) ── */
        .table-responsive table thead th:first-child {
            z-index: 4; /* Stays on top of everything */
            left: 0;
            background-color: #f8f9fa;
        }

        /* ── Sticky Left Column (Dates in body) ── */
        .table-responsive table tbody td:first-child {
            position: sticky;
            left: 0;
            background-color: #ffffff;
            z-index: 3;
            box-shadow: 2px 0 5px -2px rgba(0, 0, 0, 0.15);
        }

        /* ── Sticky Left Column (Dates in footer) ── */
        .table-responsive table tfoot td:first-child {
            position: sticky;
            left: 0;
            background-color: #666 !important; /* Keeps dark background */
            z-index: 3;
            box-shadow: 2px 0 5px -2px rgba(0, 0, 0, 0.15);
        }
    }
    @endif
</style>