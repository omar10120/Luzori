<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8" />
    <title>{{ __('locale.staff_report') }}</title>

    <style>
        * {
            padding: 0;
            margin: 0;
        }

        body {
            padding: 5px;
            margin: 0;
            font-family: sans-serif;
        }

        table {
            border-collapse: collapse;
            margin-right: auto;
            margin-left: auto;
        }

        table td,
        table th {
            border: 1px solid #000000;
            font-size: 13px !important;
            padding: 5px;
        }
    </style>
</head>

<body>
    <h3 style="text-align: center">{{ __('locale.staff_report') }}</h3>
    @if (!empty($selected_date_from) && !empty($selected_date_to))
        <p style="text-align: center; margin-bottom: 10px;">
            {{ __('field.from') }}: {{ $selected_date_from }} — {{ __('field.to') }}: {{ $selected_date_to }}
        </p>
    @endif
    {!! $template !!}
</body>

</html>
