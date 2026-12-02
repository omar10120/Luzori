<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8" />
    <title>{{ __('locale.staff_report') }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 5px;
        }
        * {
            padding: 0;
            margin: 0;
        }
        body {
            padding: 0;
            margin: 0;
            font-family: sans-serif;
            font-size: 8px; 
        }
        h3 {
            text-align: center;
            font-size: 12px;
            margin: 0 0 2px 0;
        }
        p {
            text-align: center;
            margin: 0 0 5px 0;
            font-size: 9px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
            padding: 0;
        }
        table td, table th {
            border: 1px solid #000000;
            font-size: 7px !important; /* VERY SMALL TEXT */
            padding: 1px !important;   /* VERY SMALL PADDING */
            text-align: center;
            line-height: 1 !important;
            white-space: nowrap;
        }
        th {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        tr {
            page-break-inside: avoid;
        }
        tfoot td {
            background-color: #666 !important;
            color: #fff !important;
            font-size: 7px !important;
            padding: 1px !important;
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