{{--
    Get the app (/app): the link to share, a QR code to open it on a phone, the install button when the
    browser offers one, and the steps for each device. Linked from the public navbar and footer and from
    every portal's account menu; those links hide inside the installed app (.bl-get-app).
    Public page: literal colours (bl-crimson #7A231D, bl-page #FAF3F1), no app.scss tokens.
--}}
@php $appLink = url('/app'); @endphp

<x-layouts.site>
  @push('styles')
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
    <style>
      /* no closing card overlaps the footer here, so drop the room site.css leaves for it */
      footer.bg-brand { padding-top: 48px !important; }
    </style>
  @endpush
  <style>
    .ga { padding: 3rem 0 4rem; color: #1C1C1E; }
    .ga-eyebrow { font-size: .78rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #A6322F; margin-bottom: .5rem; }
    .ga h1 { font-weight: 800; font-size: clamp(2rem, 4.5vw, 3rem); letter-spacing: -.03em; line-height: 1.05; margin-bottom: .8rem; text-wrap: balance; }
    .ga-lead { font-size: 1.05rem; color: #4A4744; max-width: 36rem; margin-bottom: 1.5rem; }
    .ga-card { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.4rem 1.5rem; height: 100%; }
    .ga-card h2 { font-size: 1.05rem; font-weight: 800; margin-bottom: .35rem; display: flex; align-items: center; gap: .5rem; }
    .ga-card h2 svg { color: #A6322F; flex-shrink: 0; }
    .ga-card p, .ga-card li { color: #4A4744; font-size: .93rem; }
    .ga-card ol { padding-left: 1.2rem; margin: .5rem 0 0; }
    .ga-card li { margin-bottom: .3rem; }
    .ga-btn { display: inline-flex; align-items: center; gap: .5rem; min-height: 48px; padding: .65rem 1.4rem; border: 0; border-radius: 12px; background: #7A231D; color: #fff; font-weight: 700; font-size: 1rem; cursor: pointer; }
    .ga-btn:hover, .ga-btn:focus-visible { background: #611B16; color: #fff; }
    .ga-btn:focus-visible { outline: 3px solid #1C1C1E; outline-offset: 2px; }
    .ga-link { display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; margin-top: 1rem; }
    .ga-link code { padding: .45rem .7rem; background: #FAF3F1; border: 1px solid #EFEAE6; border-radius: 10px; color: #7A231D; font-size: .9rem; word-break: break-all; user-select: all; }
    .ga-copy { padding: .45rem .8rem; border: 1px solid #E4E1DC; border-radius: 10px; background: #fff; color: #4A4744; font-weight: 600; font-size: .86rem; cursor: pointer; }
    .ga-copy:hover { background: #F7F4F1; }
    .ga-qr { width: 168px; height: 168px; padding: 6px; background: #fff; border: 1px solid #EFEAE6; border-radius: 12px; }
    .ga-qr svg { display: block; width: 100%; height: 100%; }
    .ga-note { display: flex; gap: .55rem; align-items: flex-start; margin: 0; font-size: .95rem; color: #4A4744; }
    .ga-note svg { flex-shrink: 0; margin-top: .15rem; color: #6B6862; }
    .ga-ok svg { color: #2E7D42; }
    [data-install-panel] .in-state { display: none; }
    [data-install-panel][data-install-state="installable"] [data-for="installable"],
    [data-install-panel][data-install-state="ios"] [data-for="ios"],
    [data-install-panel][data-install-state="installed"] [data-for="installed"],
    [data-install-panel][data-install-state="done"] [data-for="done"],
    [data-install-panel][data-install-state="other"] [data-for="other"] { display: flex; }
  </style>

  <main id="main" class="ga" tabindex="-1">
    <div class="container">
      <div class="row g-4 align-items-center mb-4">
        <div class="col-lg-8">
          <p class="ga-eyebrow">Get the app</p>
          <h1>BloodLink on your phone, one tap away.</h1>
          <p class="ga-lead">Install BloodLink to open it from your home screen in its own window, like any app. There is nothing to download from an app store: it is the same BloodLink website, you sign in the same way, and nothing more is collected.</p>

          <div data-install-panel data-install-state="other">
            <div class="in-state" data-for="installable">
              <button type="button" class="ga-btn" data-install-button>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11M7 10.5l5 5 5-5M5 20h14"/></svg>
                Install BloodLink
              </button>
            </div>
            <p class="in-state ga-note" data-for="ios">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15V3M7.5 7.5 12 3l4.5 4.5M5 12v8h14v-8"/></svg>
              <span>On iPhone or iPad: in <strong>Safari</strong>, tap <strong>Share</strong>, then <strong>Add to Home Screen</strong>.</span>
            </p>
            <p class="in-state ga-note ga-ok" data-for="installed">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M7.5 12.3l3 3 6-6.3" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
              <span>You're already using the installed BloodLink app.</span>
            </p>
            <p class="in-state ga-note ga-ok" data-for="done" role="status">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M7.5 12.3l3 3 6-6.3" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
              <span>Installed. Open BloodLink from your home screen or app list.</span>
            </p>
            <p class="in-state ga-note" data-for="other">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8v.01"/></svg>
              <span>Follow the steps below for your device. If you already installed BloodLink, there is nothing more to do.</span>
            </p>
          </div>

          <div class="ga-link">
            <span style="font-size:.9rem;color:#4A4744;">Link to share:</span>
            <code id="appLink">{{ $appLink }}</code>
            <button type="button" class="ga-copy" id="appLinkCopy">Copy link</button>
          </div>
        </div>

        {{-- The QR code is for someone on a computer; a phone is already where it would lead. --}}
        <div class="col-lg-4 d-none d-lg-flex flex-column align-items-lg-end">
          <div class="ga-qr" data-app-qr="{{ $appLink }}" role="img" aria-label="QR code for {{ $appLink }}"></div>
          <p class="mt-2 mb-0" style="font-size:.86rem;color:#6B6862;max-width:168px;">On a computer? Scan this with your phone's camera to open BloodLink there.</p>
        </div>
      </div>

      <div class="row g-3">
        <div class="col-md-4">
          <div class="ga-card">
            <h2><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6" y="2.5" width="12" height="19" rx="2.5"/><path d="M11 18.5h2"/></svg> Android</h2>
            <ol>
              <li>Open this page in <strong>Chrome</strong>.</li>
              <li>Tap <strong>Install BloodLink</strong> above, or the menu <strong>⋮</strong> then <strong>Install app</strong> (or <strong>Add to Home screen</strong>).</li>
              <li>Open BloodLink from your home screen.</li>
            </ol>
          </div>
        </div>
        <div class="col-md-4">
          <div class="ga-card">
            <h2><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6" y="2.5" width="12" height="19" rx="2.5"/><path d="M10.5 5h3"/></svg> iPhone or iPad</h2>
            <ol>
              <li>Open this page in <strong>Safari</strong>.</li>
              <li>Tap <strong>Share</strong> (the square with an arrow).</li>
              <li>Tap <strong>Add to Home Screen</strong>, then <strong>Add</strong>.</li>
            </ol>
          </div>
        </div>
        <div class="col-md-4">
          <div class="ga-card">
            <h2><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg> Computer</h2>
            <ol>
              <li>Open this page in <strong>Chrome</strong> or <strong>Edge</strong>.</li>
              <li>Click <strong>Install BloodLink</strong> above, or the install icon at the right of the address bar.</li>
              <li>BloodLink opens in its own window and appears with your other apps.</li>
            </ol>
          </div>
        </div>
      </div>

      <p class="mt-4 mb-0" style="font-size:.9rem;color:#6B6862;max-width:44rem;">The app needs an internet connection: requests, drives and stock are always live, so when you are offline it says so and reloads once you are back. Signing out on a shared phone clears the pages it saved.</p>
    </div>
  </main>

  @include('partials.install-app-script')

  @push('scripts')
  <script src="{{ asset('vendor/qrcode-generator-1.4.4/qrcode.min.js') }}"></script>
  <script nonce="{{ Vite::cspNonce() }}">
    (function () {
      const box = document.querySelector('[data-app-qr]');
      if (box && typeof qrcode !== 'undefined') {
        const qr = qrcode(0, 'M');
        qr.addData(box.dataset.appQr);
        qr.make();
        box.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
      }

      const copy = document.getElementById('appLinkCopy');
      const link = document.getElementById('appLink');
      copy.addEventListener('click', async () => {
        try {
          await navigator.clipboard.writeText(link.textContent.trim());
          copy.textContent = 'Copied';
        } catch (e) {
          // No clipboard access: select the link so it can be copied by hand.
          const range = document.createRange();
          range.selectNodeContents(link);
          const selection = window.getSelection();
          selection.removeAllRanges();
          selection.addRange(range);
          copy.textContent = 'Press Ctrl+C';
        }
        setTimeout(() => { copy.textContent = 'Copy link'; }, 2000);
      });
    })();
  </script>
  @endpush
</x-layouts.site>
