{{--
    Tags that let BloodLink be installed as an app (public/manifest.webmanifest). Every layout includes it
    in <head>, after the favicon. The public site passes its navbar red; signed-in pages follow the
    person's sidebar colour (App\Support\Appearance::themeColor).

    @include('partials.pwa-head')
    @include('partials.pwa-head', ['themeColor' => '#A6322F'])
--}}
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
<meta name="theme-color" content="{{ $themeColor ?? \App\Support\Appearance::themeColor(auth()->user()) }}">
<meta name="apple-mobile-web-app-title" content="BloodLink">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
{{-- The service worker keeps public files, the offline page and a member's own read-only pages as saved copies (see public/sw.js). --}}
<script nonce="{{ Vite::cspNonce() }}">
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {});
        });
    }

    // Inside the installed app only (display-mode: standalone): signing out returns to the welcome screen
    // (AuthenticatedSessionController::destroy reads `app=1`), and the sign-in form starts with
    // "Remember me" ticked, so the phone stays signed in; the person can untick it. On the website
    // nothing changes.
    if (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) {
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('form[action$="/logout"]').forEach(function (form) {
                var flag = document.createElement('input');
                flag.type = 'hidden';
                flag.name = 'app';
                flag.value = '1';
                form.appendChild(flag);
            });
            var remember = document.getElementById('login-remember');
            if (remember && remember.dataset.appDefault === '1') {
                remember.checked = true;
            }
        });
    }

    // Installing is offered only from Account Settings (profile.partials.install-app), never as a pop-up:
    // keep the browser's install prompt for that button. It can fire before the page's own scripts run.
    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        window.blInstallPrompt = event;
        document.dispatchEvent(new CustomEvent('bl:installable'));
    });
</script>
