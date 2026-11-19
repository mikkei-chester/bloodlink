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
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
        <!-- Icons: Phosphor, regular for normal use and fill for states (App\Support\Icons) -->
        <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/regular/style.css" integrity="sha384-6p9AefaqUhEVheRlj1mpAkbngHXy9mbYMrIdcIt4Jlc9lOLIablJq3bBsLOjGwZ7" crossorigin="anonymous">
        <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/fill/style.css" integrity="sha384-pPVoXE8ft+zxKtxIDDI7SfTK6y95NHm4qa+hKEg/hs8VkjW5IP+9/dGOPCbDpUPl" crossorigin="anonymous">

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
