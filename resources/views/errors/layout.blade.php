{{--
    Shared page for every error. It stands on its own on purpose: no Vite assets, no database, no
    signed-in user, so it still renders when the error is that the database or the build is missing.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · BloodLink</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @include('partials.pwa-head')
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
            padding: 24px 16px; background: #faf6f5; color: #2b2b2b;
            font-family: "Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }
        .card {
            width: 100%; max-width: 460px; background: #fff; border: 1px solid #ead9d7; border-radius: 16px;
            padding: 36px 32px; text-align: center; box-shadow: 0 8px 24px rgba(122, 35, 29, .08);
        }
        .brand { display: inline-flex; align-items: center; gap: 8px; color: #7A231D; font-weight: 800; font-size: 1.1rem; text-decoration: none; }
        .code { margin: 24px 0 4px; font-size: 3.25rem; font-weight: 800; line-height: 1; color: #7A231D; }
        h1 { margin: 8px 0 12px; font-size: 1.35rem; }
        p { margin: 0 0 24px; color: #555; line-height: 1.55; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; }
        .btn {
            display: inline-block; padding: 10px 20px; border-radius: 999px; font-weight: 600; text-decoration: none;
            border: 1px solid #7A231D; color: #7A231D; background: #fff;
        }
        .btn-primary { background: #7A231D; color: #fff; }
        .btn:hover { background: #5f1b16; border-color: #5f1b16; color: #fff; }
        .btn:focus-visible { outline: 3px solid #e0a39e; outline-offset: 2px; }
    </style>
</head>
<body>
    <main class="card">
        <a class="brand" href="{{ url('/') }}"><x-brand-mark size="28" /> BloodLink</a>
        <div class="code">@yield('code')</div>
        <h1>@yield('heading')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            @hasSection('actions')
                @yield('actions')
            @else
                <a class="btn btn-primary" href="{{ url('/') }}">Go to the home page</a>
                <a class="btn" href="{{ url()->previous(url('/')) }}">Go back</a>
            @endif
        </div>
    </main>
</body>
</html>
