<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

        <title>{{ config('app.name', 'BloodLink') }}</title>

        <!-- Fonts: one typeface for every sign-in and sign-up page -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" integrity="sha384-tViUnnbYAV00FLIhhi3v/dWt3Jxw4gZQcNoSCxCIFNJVCx7/D55/wXsrNIRANwdD" crossorigin="anonymous">

        <!-- Scripts -->
        @vite(['resources/css/app.scss', 'resources/js/app.js'])
        @stack('head')
        {{-- After the page styles: landingPage.css names Inter, which is never loaded --}}
        <style>
            body, h1, h2, h3, h4, h5, h6, button, input, select, textarea { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
        </style>
    </head>
    <body>
        {{ $slot }}
        @stack('scripts')
    </body>
</html>
