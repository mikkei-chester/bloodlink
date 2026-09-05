<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'BloodLink') }}</title>
    @vite(['resources/css/app.scss', 'resources/js/app.js'])
</head>
<body>
    <nav class="navbar navbar-expand-sm navbar-light bg-white border-bottom">
        <div class="container">
            <a class="navbar-brand fw-semibold" href="{{ url('/') }}">BloodLink</a>
            <div class="d-flex gap-2">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-primary">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline-secondary">Log in</a>
                    <a href="{{ route('register') }}" class="btn btn-primary">Register</a>
                @endauth
            </div>
        </div>
    </nav>

    <div class="bg-primary text-white py-5">
        <div class="container text-center py-4">
            <h1 class="display-5 fw-semibold mb-3">Connecting donors and requests in real time</h1>
            <p class="lead mb-4">A platform to find blood donors nearby, post urgent requests, and support SDG 3 — Good Health and Well-Being.</p>
            <div class="d-flex gap-2 justify-content-center">
                <a href="{{ route('requests.index') }}" class="btn btn-light">Browse requests</a>
                @guest
                    <a href="{{ route('register') }}" class="btn btn-outline-light">Become a donor</a>
                @endguest
            </div>
        </div>
    </div>

    <div class="container py-5 text-center text-muted">
        <p class="mb-0">Built for academic purposes &middot; SDG 3: Good Health and Well-Being</p>
    </div>
</body>
</html>