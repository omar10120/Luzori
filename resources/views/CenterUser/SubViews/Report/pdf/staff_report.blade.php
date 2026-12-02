<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8" />
    <title>{{ __('locale.staff_report') }}</title>

    <style>
        /* Force Landscape and small margins to maximize space */
        @page {
            size: A4 landscape;
            margin: 5mm;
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
        }

        h3 {
            font-size: 16px !important;
            margin-bottom: 2px;
        }

        p {
            font-size: 12px !important;
            margin-bottom: 5px !important;
        }

        table {
            border-collapse: collapse;
            margin-right: auto;
            margin-left: auto;
            width: 100%;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            page-break-inside: avoid !important; /* Prevents table from splitting */
        }

        /* Drastically reduce padding and font size to fit 31 days on one page */
        table td,
        table th {
            border: 1px solid #000000;
            font-size: 9px !important; /* Reduced from 13px to 9px */
            padding: 1px 2px !important; /* Reduced from 5px to 1px */
            line-height: 1.2 !important;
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