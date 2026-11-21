{{--
    Shown by the service worker (public/sw.js) when a page cannot load. It is saved on the device and
    opened without a connection, so it must stand alone: inline styles, the mark drawn inline, the
    system font, nothing from another file or site. Literal colours (bl-crimson, bl-page), as on the
    other public pages.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#7A231D">
    <title>You're offline · BloodLink</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body { height: 100%; }
        body {
            margin: 0; display: flex; flex-direction: column;
            background: #FAF3F1; color: #1C1C1E;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            line-height: 1.5;
        }
        .bar {
            display: flex; align-items: center; gap: .5rem;
            padding: .85rem max(1rem, env(safe-area-inset-right)) .85rem max(1rem, env(safe-area-inset-left));
            padding-top: max(.85rem, env(safe-area-inset-top));
            background: #7A231D; color: #fff; font-weight: 800; letter-spacing: .03em;
        }
        main { flex: 1; display: grid; place-items: center; padding: 1.5rem 1rem; }
        .card {
            width: 100%; max-width: 26rem; padding: 1.75rem 1.5rem; text-align: center;
            background: #fff; border: 1px solid #EFEAE6; border-radius: 16px;
        }
        .icon {
            display: grid; place-items: center; width: 56px; height: 56px; margin: 0 auto 1rem;
            border-radius: 14px; background: #FBE3E1; color: #A6322F;
        }
        h1 { margin: 0 0 .4rem; font-size: 1.35rem; font-weight: 800; letter-spacing: -.01em; }
        p { margin: 0 0 1.25rem; color: #4A4744; font-size: .95rem; }
        button {
            min-height: 44px; padding: .55rem 1.25rem; border: 1px solid #7A231D; border-radius: 10px;
            background: #7A231D; color: #fff; font: inherit; font-weight: 600; cursor: pointer;
        }
        button:hover { background: #611B16; border-color: #611B16; }
        button:focus-visible { outline: 3px solid #1C1C1E; outline-offset: 2px; }
        @media (prefers-reduced-motion: no-preference) { button { transition: transform 120ms ease; } button:active { transform: scale(.97); } }
    </style>
</head>
<body>
    <div class="bar"><x-brand-mark size="26" /> BLOODLINK</div>
    <main>
        <div class="card" role="status">
            <div class="icon" aria-hidden="true">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 8.5a15 15 0 0 1 20 0M5.5 12.2a10 10 0 0 1 13 0M9 15.8a5 5 0 0 1 6 0M12 19.5h.01M3 3l18 18"/></svg>
            </div>
            <h1>You're offline</h1>
            <p>BloodLink needs a connection to show live requests, drives and stock. This page will reload by itself when you're back online.</p>
            <button type="button" id="retry">Try again</button>
        </div>
    </main>
    <script nonce="{{ Vite::cspNonce() }}">
        (function () {
            function retry() { location.reload(); }
            document.getElementById('retry').addEventListener('click', retry);
            window.addEventListener('online', retry);
        })();
    </script>
</body>
</html>
