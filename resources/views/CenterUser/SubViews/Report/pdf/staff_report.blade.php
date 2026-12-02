<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8" />
    <title>{{ __('locale.staff_report') }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }
        body {
            font-family: sans-serif;
            font-size: 8px;
            margin: 0;
            padding: 0;
        }
        h3 { font-size: 14px; margin: 0 0 2px 0; text-align: center; }
        p { font-size: 9px; margin: 0 0 5px 0; text-align: center; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
            padding: 0;
        }
        /* Force mPDF to make rows exactly 12px tall */
        tr {
            height: 12px !important; 
        }
        td, th {
            border: 1px solid #000;
            padding: 0px !important; /* Absolutely no padding */
            margin: 0;
            font-size: 8px !important;
            line-height: 12px !important; /* Match row height */
            text-align: center;
            vertical-align: middle;
            white-space: nowrap;
        }
        th {
            background-color: #f8f9fa;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <h3>{{ __('locale.staff_report') }}</h3>
    @if (!empty($selected_date_from) && !empty($selected_date_to))
        <p>{{ __('field.from') }}: {{ $selected_date_from }} — {{ __('field.to') }}: {{ $selected_date_to }}</p>
    @endif
    {!! $template !!}
</body>
</html>