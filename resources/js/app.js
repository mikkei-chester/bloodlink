import * as bootstrap from 'bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// ===== Phones and the installed app (partials.app-topbar, app-tabbar, app-welcome) =====
// Kept here, not inline, so the Content-Security-Policy never has to allow page scripts for it.

const isPhone = () => window.matchMedia('(max-width: 767.98px)').matches;
const isInstalledApp = () => window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

// Back in the top bar: go back through this site's history when there is some; otherwise the link
// opens the portal's home page (a page opened from a notification or a shared link has no history).
document.addEventListener('click', (event) => {
    const back = event.target.closest('[data-app-back]');
    if (!back) return;

    let cameFromHere = false;
    try { cameFromHere = document.referrer !== '' && new URL(document.referrer).origin === window.location.origin; } catch (e) {}

    if (cameFromHere && window.history.length > 1) {
        event.preventDefault();
        window.history.back();
    }
});

// "How the app works": opens by itself once per device the first time the installed app is used on a
// phone, and whenever the menu's "How the app works" is tapped. The mark stays in this browser.
(() => {
    const sheet = document.getElementById('appWelcome');
    if (!sheet) return;

    const SEEN = 'bl.appWelcome.v1';
    const shell = document.querySelector('.app-shell');
    const done = sheet.querySelector('[data-app-welcome-close]');
    let returnTo = null;

    const open = () => {
        returnTo = document.activeElement;
        sheet.hidden = false;
        if (shell) shell.inert = true;
        requestAnimationFrame(() => sheet.classList.add('show'));
        done?.focus();
        try { localStorage.setItem(SEEN, '1'); } catch (e) {}
    };

    const close = () => {
        sheet.classList.remove('show');
        if (shell) shell.inert = false;
        sheet.hidden = true;
        returnTo?.focus?.();
    };

    done?.addEventListener('click', close);
    sheet.addEventListener('click', (event) => { if (event.target === sheet) close(); });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !sheet.hidden) close(); });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-app-welcome-open]')) return;
        event.preventDefault();
        const drawer = document.getElementById('appSidebar');
        const instance = drawer ? bootstrap.Offcanvas.getInstance(drawer) : null;
        if (instance && drawer.classList.contains('show')) {
            drawer.addEventListener('hidden.bs.offcanvas', open, { once: true });
            instance.hide();
        } else {
            open();
        }
    });

    let seen = false;
    try { seen = localStorage.getItem(SEEN) === '1'; } catch (e) { seen = true; }
    if (!seen && isPhone() && isInstalledApp()) open();
})();

// A table wider than the phone scrolls sideways inside its box. Say so above it, and fade the edge
// that still has columns hidden behind it, so nobody misses the Status or Action column.
(() => {
    const boxes = document.querySelectorAll('.app-main .table-responsive');
    if (!boxes.length) return;

    const update = (box) => {
        const hidden = box.scrollWidth - box.clientWidth > 4;
        box.classList.toggle('is-scrollable', hidden);
        box.classList.toggle('at-end', box.scrollLeft + box.clientWidth >= box.scrollWidth - 4);

        let hint = box.previousElementSibling;
        if (!hint || !hint.classList.contains('app-scroll-hint')) {
            if (!hidden) return;
            hint = document.createElement('p');
            hint.className = 'app-scroll-hint';
            hint.innerHTML = '<i class="ph ph-hand-swipe-left" aria-hidden="true"></i> Swipe the table sideways to see every column';
            box.before(hint);
        }
        hint.hidden = !hidden;
    };

    boxes.forEach((box) => {
        update(box);
        box.addEventListener('scroll', () => box.classList.toggle('at-end', box.scrollLeft + box.clientWidth >= box.scrollWidth - 4), { passive: true });
    });

    let frame = 0;
    window.addEventListener('resize', () => {
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(() => boxes.forEach(update));
    });
})();

// <form data-confirm="Question?">: ask before sending. The Content-Security-Policy blocks inline
// onsubmit="" handlers, so every page uses this instead. It listens in the capture phase, so a
// Cancel stops the form's own submit listeners (busy buttons and the like) as well.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) return;

    if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        event.stopImmediatePropagation();
    }
}, true);

// ===== Pressed state for every form that sends something (POST, PUT, PATCH, DELETE) =====
// The button shows it was pressed (a spinner, or the <form data-busy="Sending…"> wording) and a
// second click or Enter cannot send the same form twice. The button is NOT disabled, because a
// disabled submit button drops its own name/value from the request; pointer-events are switched off
// in CSS (.is-busy) instead. Skipped when another listener already cancelled the submit (a failed
// check), when the form opts out (data-no-busy) or opens in a new tab, and when the page already
// disabled the button itself (the sign-up forms). It gives up after 30 s so a form whose answer is a
// file download, or a request that never comes back, is not left looking stuck.
(() => {
    const BUSY_MS = 30000;
    const busyForms = new Set();

    const release = (form) => {
        const state = form.__blBusy;
        if (!state) return;
        clearTimeout(state.timer);
        state.button.classList.remove('is-busy');
        state.button.removeAttribute('aria-busy');
        if (state.html !== null) state.button.innerHTML = state.html;
        delete form.__blBusy;
        busyForms.delete(form);
    };

    // A second submit of a form that is already on its way: stop it before anything else hears it.
    // Registered after the data-confirm listener above, so a Cancel never gets this far.
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (form instanceof HTMLFormElement && form.__blBusy) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || event.defaultPrevented) return;
        if (form.method.toLowerCase() === 'get' || form.hasAttribute('data-no-busy')) return;
        if (form.target && form.target !== '_self') return;

        const button = event.submitter || form.querySelector('button[type="submit"], button:not([type]), input[type="submit"]');
        if (!button || button.disabled || button.tagName === 'INPUT') return;

        const label = form.dataset.busy || button.dataset.busy || null;
        button.classList.add('is-busy');
        button.setAttribute('aria-busy', 'true');

        const state = { button, html: null, timer: setTimeout(() => release(form), BUSY_MS) };
        if (label) {
            state.html = button.innerHTML;
            const text = document.createElement('span');
            text.textContent = label;
            button.replaceChildren(text);
        }
        form.__blBusy = state;
        busyForms.add(form);
    });

    // Back to this page from the browser's cache (the Back button or a swipe): nothing is on its way.
    window.addEventListener('pageshow', () => busyForms.forEach(release));
})();
