<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8" />
    <title>{{ __('locale.stock_orders_report') }}</title>
    <style>
        * { padding: 0; margin: 0; }
        body { padding: 5px; margin: 0; font-family: sans-serif; }
        table { border-collapse: collapse; margin-right: auto; margin-left: auto; width: 100%; }
        table td, table th { border: 1px solid #000000; font-size: 10px !important; padding: 3px; }
        a { color: inherit; text-decoration: none; }
    </style>
</head>
<body>
    <h3 style="text-align: center; margin-bottom: 8px;">{{ __('locale.stock_orders_report') }}</h3>
    {!! $template !!}
</body>
</html>
