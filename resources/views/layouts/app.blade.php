<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }} - @yield('title', 'File Manager')</title>

    @fileManagerStyles
    @yield('customCss')

    @once
        <style>
            body.fm-standalone-body {
                margin: 0;
                min-height: 100vh;
                background: #f6f7fb;
            }

            body.fm-standalone-body .fm-page {
                min-height: 100vh;
            }
        </style>
    @endonce
</head>

<body class="fm-standalone-body">
    @yield('content')

    @yield('scripts')
</body>

</html>
