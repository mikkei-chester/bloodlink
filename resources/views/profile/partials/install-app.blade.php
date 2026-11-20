{{--
    Account Settings: install BloodLink on this device (PWA plan, phase 3). The browser's install prompt is
    caught in partials.pwa-head and only offered here. One message shows at a time (data-install-state):
      other        no prompt available yet (also the state without JavaScript)
      installable  the browser can install now: the button
      ios          iPhone or iPad: Safari's Share > Add to Home Screen steps
      installed    this page is open in the installed app
      done         just installed from the button
--}}
<div class="fda-panel mb-3" style="height:auto;" id="installApp" data-install-state="other">
    <h2><i class="ph ph-device-mobile"></i> BloodLink on this device</h2>
    <p class="hint">Install BloodLink to open it from your home screen or desktop in its own window. It is the same website: you sign in the same way and nothing more is collected.</p>

    <div class="in-state" data-for="installable">
        <button type="button" class="fda-btn" id="installAppButton"><i class="ph ph-download-simple"></i> Install BloodLink</button>
    </div>

    <p class="in-state in-note" data-for="ios">
        <i class="ph ph-export" aria-hidden="true"></i>
        <span>On iPhone or iPad, open this page in <strong>Safari</strong>, tap <strong>Share</strong>, then <strong>Add to Home Screen</strong>.</span>
    </p>

    <p class="in-state in-note in-ok" data-for="installed">
        <i class="ph-fill ph-check-circle" aria-hidden="true"></i>
        <span>You're using the installed BloodLink app on this device.</span>
    </p>

    <p class="in-state in-note in-ok" data-for="done" role="status">
        <i class="ph-fill ph-check-circle" aria-hidden="true"></i>
        <span>Installed. Open BloodLink from your home screen or app list.</span>
    </p>

    <p class="in-state in-note" data-for="other">
        <i class="ph ph-info" aria-hidden="true"></i>
        <span>If your browser can install sites, it offers it in its menu: in Chrome or Edge, look for <strong>Install BloodLink</strong> or <strong>Add to Home screen</strong>. If you already installed it, there is nothing more to do.</span>
    </p>
</div>

@push('scripts')
<script>
    (function () {
        const panel = document.getElementById('installApp');
        if (!panel) return;
        const button = document.getElementById('installAppButton');
        const setState = (state) => { panel.dataset.installState = state; };

        const standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        const ios = /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

        if (standalone) setState('installed');
        else if (window.blInstallPrompt) setState('installable');
        else if (ios) setState('ios');

        document.addEventListener('bl:installable', () => { if (!standalone) setState('installable'); });
        window.addEventListener('appinstalled', () => { window.blInstallPrompt = null; setState('done'); });

        button.addEventListener('click', async () => {
            const prompt = window.blInstallPrompt;
            if (!prompt) return;
            prompt.prompt();
            const { outcome } = await prompt.userChoice;
            // A prompt can be used once; the browser offers a new one later if it was dismissed.
            window.blInstallPrompt = null;
            setState(outcome === 'accepted' ? 'done' : 'other');
        });
    })();
</script>
@endpush
