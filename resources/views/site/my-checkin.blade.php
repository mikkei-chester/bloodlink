{{--
    A member's check-in QR from the code saved on the phone. The service worker saves this page (public/sw.js,
    PRECACHE) so it opens with no connection, and it holds no personal data: the code is read from the
    phone's own storage ("bl.checkin", written by partials.checkin-qr, removed at sign-out). Like /offline it
    stands alone: inline CSS and the system font, plus the self-hosted QR library, which is saved with it.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#7A231D">
    <title>My check-in code · BloodLink</title>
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
        .card { width: 100%; max-width: 24rem; padding: 1.5rem; text-align: center; background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; }
        h1 { margin: 0 0 .25rem; font-size: 1.25rem; font-weight: 800; letter-spacing: -.01em; }
        p { margin: 0 0 1rem; color: #4A4744; font-size: .9rem; }
        /* White and large, so a scanner reads it from a phone screen */
        #qr { width: min(100%, 17rem); aspect-ratio: 1; margin: 0 auto 1rem; padding: .5rem; background: #fff; border: 1px solid #EFEAE6; border-radius: 12px; }
        #qr svg { display: block; width: 100%; height: 100%; }
        #codeText { margin: 0 0 .25rem; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-weight: 800; font-size: 1.3rem; letter-spacing: .08em; color: #7A231D; }
        .small { font-size: .8rem; color: #6B6663; margin: 0 0 1rem; }
        .row { display: flex; flex-wrap: wrap; gap: .5rem; justify-content: center; }
        a.btn, button {
            display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: .55rem 1.1rem;
            border: 1px solid #7A231D; border-radius: 10px; background: #7A231D; color: #fff;
            font: inherit; font-weight: 600; text-decoration: none; cursor: pointer;
        }
        button.quiet { background: #fff; color: #7A231D; }
        a.btn:focus-visible, button:focus-visible { outline: 3px solid #1C1C1E; outline-offset: 2px; }
        [hidden] { display: none !important; }
    </style>
</head>
<body>
@include('partials.test-site-banner')
    <div class="bar"><x-brand-mark size="26" /> BLOODLINK</div>
    <main>
        <div class="card">
            <section id="saved" hidden>
                <h1>My check-in code</h1>
                <p>Show this to the blood bank staff. It works without a connection.</p>
                <div id="qr" role="img" aria-label="Check-in QR code"></div>
                <p id="codeText"></p>
                <p class="small" id="savedAt"></p>
                <div class="row">
                    <button type="button" class="quiet" id="forget">Remove from this phone</button>
                </div>
            </section>

            <section id="empty" hidden>
                <h1>Nothing saved yet</h1>
                <p>Open your donor card, or a drive you signed up for, once while you are connected. Your check-in code is then kept on this phone and shown here without a connection.</p>
                <div class="row"><a class="btn" href="/start">Open BloodLink</a></div>
            </section>
        </div>
    </main>

    <script src="{{ asset('vendor/qrcode-generator-1.4.4/qrcode.min.js') }}"></script>
    <script nonce="{{ Vite::cspNonce() }}">
        (function () {
            var KEY = 'bl.checkin';
            var saved = null;
            try { saved = JSON.parse(localStorage.getItem(KEY) || 'null'); } catch (e) { saved = null; }
            // Only a well-formed code is drawn; anything else is treated as nothing saved.
            var ok = saved && typeof saved.code === 'string' && /^[A-Z2-9]{10}$/.test(saved.code)
                && typeof qrcode !== 'undefined';

            if (!ok) { document.getElementById('empty').hidden = false; return; }

            var qr = qrcode(0, 'M');
            // Built from this address, so a changed web address never leaves an old link in the QR.
            qr.addData(location.origin + '/organization/check-in/' + saved.code);
            qr.make();
            document.getElementById('qr').innerHTML = qr.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
            document.getElementById('codeText').textContent = saved.code.replace(/(.{5})/g, '$1-').replace(/-$/, '');

            var when = new Date(saved.saved);
            if (!isNaN(when)) {
                document.getElementById('savedAt').textContent = 'Saved on this phone on ' + when.toLocaleDateString(undefined, { dateStyle: 'medium' }) + '.';
            }
            document.getElementById('saved').hidden = false;

            document.getElementById('forget').addEventListener('click', function () {
                try { localStorage.removeItem(KEY); } catch (e) {}
                location.reload();
            });
        })();
    </script>
</body>
</html>
