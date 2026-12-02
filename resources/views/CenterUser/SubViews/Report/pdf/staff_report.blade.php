<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8" />
    <title>{{ __('locale.staff_report') }}</title>

    <style>
        /* Maximize space with 2mm margins */
        @page {
            size: A4 landscape;
            margin: 2mm;
        }

        * {
            padding: 0;
            margin: 0;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        body {
            padding: 0;
            margin: 0;
            font-family: sans-serif;
            font-size: 7px !important; /* Force base font to be tiny */
        }

        h3 {
            font-size: 12px !important;
            margin-bottom: 2px;
        }

        p {
            font-size: 9px !important;
            margin-bottom: 4px !important;
        }

        table {
            border-collapse: collapse;
            margin-right: auto;
            margin-left: auto;
            width: 100%;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            page-break-inside: auto !important; /* CHANGED: Let the table break naturally if needed */
        }

        /* Force tight rows to fit all 31 days */
        table td,
        table th {
            border: 1px solid #000000;
            font-size: 7px !important; /* Very small text */
            padding: 1px 1px !important; /* Minimal padding */
            line-height: 1 !important; /* No extra vertical space */
            text-align: center;
        }

        /* ONLY prevent individual rows from splitting */
        tr {
            page-break-inside: avoid !important;
        }
    </style>
</head>

<body>
    <h3 style="text-align: center">{{ __('locale.staff_report') }}</h3>
    @if (!empty($selected_date_from) && !empty($selected_date_to))
        <p style="text-align: center;">
            {{ __('field.from') }}: {{ $selected_date_from }} — {{ __('field.to') }}: {{ $selected_date_to }}
        </p>
    @endif
    {!! $template !!}
</body>

</html>