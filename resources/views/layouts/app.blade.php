<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'OLX Price Tracker')</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px auto; max-width: 440px; padding: 0 16px; color: #333; }
        a { color: #2563eb; }
        @yield('styles')
    </style>
</head>
<body>
    @yield('content')
    @yield('scripts')
</body>
</html>
