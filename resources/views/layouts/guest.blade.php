<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        @include('partials.pwa-head')

        <title>{{ config('app.name', 'BloodLink') }}</title>

        <!-- Fonts: one typeface for every sign-in and sign-up page -->
        <link rel="stylesheet" href="{{ asset('vendor/fonts/fonts.css') }}">
        <!-- Icons: Phosphor, regular for normal use and fill for states (App\Support\Icons) -->
        <link rel="stylesheet" href="{{ asset('vendor/phosphor-2.1.1/regular/style.css') }}">
        <link rel="stylesheet" href="{{ asset('vendor/phosphor-2.1.1/fill/style.css') }}">

        <!-- Scripts -->
        @vite(['resources/css/app.scss', 'resources/js/app.js'])
        @stack('head')
        {{-- After the page styles: landingPage.css names Inter, which is never loaded --}}
        <style>
            body, h1, h2, h3, h4, h5, h6, button, input, select, textarea { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
        </style>
    </head>
    <body>
    @include('partials.test-site-banner')
        {{ $slot }}
        @stack('scripts')
    </body>
</html>
