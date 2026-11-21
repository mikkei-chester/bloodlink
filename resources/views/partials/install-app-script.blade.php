{{--
    Drives every "install BloodLink" panel on a page: the Get the app page (site.app) and the panel in
    Account Settings (profile.partials.install-app). The browser's install prompt is caught early in
    partials.pwa-head (window.blInstallPrompt, event bl:installable).

    Mark a panel with data-install-panel (its data-install-state shows one message: other, installable,
    ios, installed, done) and its button with data-install-button, then @include this partial once.
--}}
@pushOnce('scripts')
<script nonce="{{ Vite::cspNonce() }}">
    (function () {
        const panels = document.querySelectorAll('[data-install-panel]');
        if (!panels.length) return;
        const setState = (state) => panels.forEach((panel) => { panel.dataset.installState = state; });

        const standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        const ios = /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

        if (standalone) setState('installed');
        else if (window.blInstallPrompt) setState('installable');
        else if (ios) setState('ios');

        document.addEventListener('bl:installable', () => { if (!standalone) setState('installable'); });
        window.addEventListener('appinstalled', () => { window.blInstallPrompt = null; setState('done'); });

        document.querySelectorAll('[data-install-button]').forEach((button) => {
            button.addEventListener('click', async () => {
                const prompt = window.blInstallPrompt;
                if (!prompt) return;
                prompt.prompt();
                const { outcome } = await prompt.userChoice;
                // A prompt can be used once; the browser offers a new one later if it was dismissed.
                window.blInstallPrompt = null;
                setState(outcome === 'accepted' ? 'done' : 'other');
            });
        });
    })();
</script>
@endPushOnce
