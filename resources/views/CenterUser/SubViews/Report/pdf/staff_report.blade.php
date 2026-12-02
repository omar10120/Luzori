<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8" />
    <title>{{ __('locale.staff_report') }}</title>

    <style>
        /* Force landscape orientation and remove default margins */
        @page {
            size: A4 landscape;
            margin: 10px;
        }

        * {
            padding: 0;
            margin: 0;
        }

        body {
            padding: 0;
            margin: 0;
            font-family: sans-serif;
            font-size: 9px; /* Reduced base font size */
        }

        h3 {
            text-align: center;
            font-size: 14px;
            margin-bottom: 5px;
        }

        p {
            text-align: center;
            margin-bottom: 8px;
            font-size: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-right: auto;
            margin-left: auto;
            table-layout: fixed; /* Ensures columns don't expand too much */
        }

        table td,
        table th {
            border: 1px solid #000000;
            font-size: 8px !important; /* Drastically reduced to fit columns */
            padding: 2px 1px !important; /* Reduced padding to fit rows vertically */
            text-align: center;
            line-height: 1.1;
            white-space: nowrap; /* Prevents names from wrapping and increasing row height */
            overflow: hidden;
            text-overflow: ellipsis;
        }

        th {
            background-color: #f8f9fa;
            font-weight: bold;
            height: 20px;
        }

        /* Prevent rows from splitting across pages */
        tr {
            page-break-inside: avoid;
        }
        
        tfoot td {
            background-color: #666 !important;
            color: #fff !important;
            font-size: 7.5px !important; /* Slightly smaller for footers to fit */
        }
    </style>
</head>

<body>
    <h3>{{ __('locale.staff_report') }}</h3>
    @if (!empty($selected_date_from) && !empty($selected_date_to))
        <p>
            {{ __('field.from') }}: {{ $selected_date_from }} — {{ __('field.to') }}: {{ $selected_date_to }}
        </p>
    @endif
    {!! $template !!}
</body>

</html>