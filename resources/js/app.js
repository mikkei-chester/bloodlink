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
        // A box that scrolls must be reachable by keyboard, so arrow keys can scroll it (WCAG 2.1.1).
        if (hidden) {
            box.tabIndex = 0;
            box.setAttribute('role', 'region');
            box.setAttribute('aria-label', 'Table, scrolls sideways');
        } else if (box.getAttribute('aria-label') === 'Table, scrolls sideways') {
            box.removeAttribute('tabindex');
            box.removeAttribute('role');
            box.removeAttribute('aria-label');
        }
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

// ===== Live search boxes =====
// One line inside a search box's result list: "Searching…", "No member matches." or that the search failed, so
// a slow connection or an empty answer never looks like a broken box. Page scripts call it before they fetch.
window.blSearchNote = (list, text, failed = false) => {
    const row = document.createElement('div');
    row.className = 'list-group-item ' + (failed ? 'text-danger' : 'ob-muted');
    row.setAttribute('role', 'status');
    row.textContent = text;
    list.replaceChildren(row);
    list.style.display = 'block';
};

// While a search is on its way: three still grey rows shaped like the answer (css: .bl-skel), with the words kept
// for screen readers in a hidden status line. Typing on while it waits does not rebuild them.
window.blSearchWait = (list, text = 'Searching…', rows = 3) => {
    list.style.display = 'block';
    if (list.firstElementChild?.classList.contains('bl-skel-status')) return;

    const status = document.createElement('span');
    status.className = 'bl-skel-status visually-hidden';
    status.setAttribute('role', 'status');
    status.textContent = text;

    const rowClass = 'bl-skel-row' + (list.classList.contains('list-group') ? ' list-group-item' : '');
    const bars = Array.from({ length: rows }, () => {
        const row = document.createElement('div');
        row.className = rowClass;
        row.setAttribute('aria-hidden', 'true');
        row.innerHTML = '<span class="bl-skel"></span>';
        return row;
    });

    list.replaceChildren(status, ...bars);
};

// ===== Optimistic forms: <form data-optimistic> =====
// For small, reversible switches only (the donor "available" toggle, drive sign-up and cancel; never
// stock, requests or anything another person is told about). The page shows the result straight away
// and this sends the form in the background, asking for JSON. The page listens on the form for:
//   bl:optimistic  show the new state now (keep a snapshot, so it can be undone)
//   bl:confirmed   the server accepted it (event.detail is its answer, including `message`)
//   bl:rolledback  the server refused it or could not be reached: put the snapshot back and show
//                  event.detail.message ("Nothing was changed")
// Without JavaScript the form is an ordinary POST, so nothing depends on this. A signed-out or
// expired session (401/419) reloads the page so the person lands on sign-in instead of seeing a
// false "saved".
document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-optimistic') || event.defaultPrevented) return;
    if (!window.fetch) return;

    event.preventDefault();
    if (form.__blSending) return;
    form.__blSending = true;

    // What is sent is fixed here, before the page changes the form to show the new state.
    const url = form.action;
    const body = new FormData(form);

    const say = (name, detail = {}) => form.dispatchEvent(new CustomEvent(name, { bubbles: true, detail }));
    say('bl:optimistic');

    try {
        const response = await fetch(url, {
            method: 'POST', // a DELETE form carries _method, as Laravel expects
            body,
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });

        if (response.status === 401 || response.status === 419) {
            window.location.reload();
            return;
        }

        const data = await response.json().catch(() => null);
        if (!response.ok || !data || data.ok === false) {
            say('bl:rolledback', { message: (data && data.message) || 'Something went wrong, so nothing was changed. Please try again.' });
        } else {
            say('bl:confirmed', data);
        }
    } catch (error) {
        say('bl:rolledback', { message: 'Could not reach BloodLink, so nothing was changed. Check your connection and try again.' });
    } finally {
        form.__blSending = false;
    }
});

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

// ===== Check-in QR with no signal =====
// The member layout carries the member's check-in code on every page. It is kept on this phone ("bl.checkin") so
// /my-check-in (saved by the service worker) can draw the QR at a drive with no connection, even if the donor card
// was never opened. It is the same code the QR already carries, never leaves the phone from here, and is removed at
// sign-out (below). persist() asks the browser not to clear it when the phone is short of space.
(() => {
    const el = document.querySelector('[data-checkin-keep]');
    if (!el || !el.dataset.code) return;
    try {
        localStorage.setItem('bl.checkin', JSON.stringify({ code: el.dataset.code, url: el.dataset.url, saved: new Date().toISOString() }));
    } catch (e) { /* storage blocked: the QR on the donor card still works online */ }
    try { navigator.storage?.persist?.()?.catch?.(() => {}); } catch (e) { /* not offered: fine */ }
})();

// ===== Saved pages (offline, read only) =====
// The service worker (public/sw.js) keeps a copy of a member's own read-only pages and shows it when the live
// page cannot load; it then writes data-saved-at on <html>. Every cache of saved pages is named
// "bloodlink-pages...": this deletes them all (sign-out, and "Remove saved pages" in Account Settings).
const clearSavedPages = () => {
    if (!window.caches) return Promise.resolve();
    return caches.keys()
        .then((names) => Promise.all(names.filter((name) => name.startsWith('bloodlink-pages')).map((name) => caches.delete(name))))
        .catch(() => {});
};

// A saved copy is read only: show the bar, and do not send forms from it (a stale page's security token would
// be refused anyway, and the person would think something was sent). Signing out is the one thing that works.
(() => {
    const savedAt = Number(document.documentElement.dataset.savedAt);
    if (!savedAt) return;

    document.documentElement.classList.add('is-saved-copy');
    const bar = document.getElementById('savedCopyBar');
    if (bar) {
        const when = bar.querySelector('[data-saved-when]');
        if (when) {
            when.textContent = new Date(savedAt).toLocaleString([], { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' });
        }
        bar.hidden = false;
        bar.querySelector('[data-saved-retry]')?.addEventListener('click', () => window.location.reload());
    }

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || /\/logout$/.test(form.getAttribute('action') || '')) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        if (bar) {
            bar.classList.add('is-attn');
            bar.scrollIntoView({ block: 'center', behavior: 'smooth' });
            setTimeout(() => bar.classList.remove('is-attn'), 1600);
        }
    }, true);
})();

// Account Settings > Saved pages: <button data-clear-saved-pages> deletes them now.
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-clear-saved-pages]');
    if (!button) return;
    clearSavedPages().then(() => {
        const note = document.querySelector('[data-saved-pages-done]');
        if (note) note.hidden = false;
    });
});

// Signing out also forgets what this phone kept for the next person on it: the check-in code saved for the
// offline QR page (partials.checkin-qr saves it; /my-check-in shows it) and the saved pages above. The form is
// held for an instant while the saved pages are deleted, so leaving the page cannot cut that short.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form instanceof HTMLFormElement && /\/logout$/.test(form.getAttribute('action') || '')) {
        try { localStorage.removeItem('bl.checkin'); } catch (e) { /* storage blocked: nothing was saved */ }

        if (window.caches && !form.__blSavedCleared) {
            event.preventDefault();
            form.__blSavedCleared = true;
            Promise.race([clearSavedPages(), new Promise((resolve) => setTimeout(resolve, 1500))]).then(() => form.submit());
        }
    }
}, true);

// The sidebar menu keeps its scroll position from page to page, so a long menu does not jump back to the top
// after every click. Saved per tab (sessionStorage) as the page is left, put back as the next one loads.
(function () {
    const KEY = 'bl.sidebarScroll';
    const nav = () => document.querySelector('.sidebar-nav');
    document.addEventListener('DOMContentLoaded', () => {
        const el = nav();
        if (!el) return;
        try {
            const saved = parseInt(sessionStorage.getItem(KEY) || '0', 10);
            if (saved > 0) el.scrollTop = saved;
        } catch (e) { /* storage blocked: the menu simply starts at the top */ }
    });
    window.addEventListener('pagehide', () => {
        const el = nav();
        if (!el) return;
        try { sessionStorage.setItem(KEY, String(el.scrollTop)); } catch (e) { /* ignore */ }
    });
})();

// ===== Instant feedback when moving between pages =====
// A click used to show nothing until the next page was ready. Now a thin line runs along the top (css:
// html.is-navigating, app.scss) for any link or form in the signed-in app, and a menu item you press turns active
// at once, so the app answers the moment you press, however long the server takes. Pages are built on the server,
// so this line, not a skeleton of the next page, is the honest "on its way". If the move does not happen (a
// cancelled load, or coming back from the browser's cache) everything is put back as it was. Files (CSV exports,
// calendar files, documents, pictures) are downloads that leave this page in place, so they never start it.
// Two listeners on the document for the whole app; nothing runs until a press.
(function () {
    const root = document.documentElement;
    const SCOPE = '.app-shell';
    let undo = null;
    let timer = null;

    const restore = () => {
        clearTimeout(timer);
        root.classList.remove('is-navigating');
        if (undo) { undo(); undo = null; }
    };

    const start = () => {
        restore();
        root.classList.add('is-navigating');
        timer = setTimeout(restore, 15000);
    };

    const isFile = (url) => /\.(csv|ics|pdf|png|jpe?g|webp|zip)$/i.test(url.pathname)
        || /\/document$/.test(url.pathname)
        || url.pathname.startsWith('/avatars/');

    // A form that goes to another page: a filter, a search, or a save that answers with the next page. Listens last
    // (bubbling, after the confirm, optimistic and saved-copy listeners), so a cancelled or background send is skipped.
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (event.defaultPrevented || !(form instanceof HTMLFormElement) || !form.closest(SCOPE)) return;
        if ((form.target && form.target !== '_self') || form.hasAttribute('data-no-progress')) return;
        let action;
        try { action = new URL(form.action, window.location.href); } catch (e) { return; }
        if (action.origin !== window.location.origin || isFile(action)) return;
        start();
    });

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        const link = event.target.closest('a[href]');
        if (!link || !link.closest(SCOPE)) return;
        if (link.hasAttribute('download') || link.hasAttribute('data-bs-toggle') || link.hasAttribute('data-no-progress') || (link.target && link.target !== '_self')) return;
        if (link.origin !== window.location.origin || isFile(link)) return;
        if (link.pathname === window.location.pathname && link.search === window.location.search) return; // same page or an in-page anchor

        start();

        const menuItem = link.closest('.sidebar-nav, .app-tabbar') ? link : null;
        if (menuItem) {
            const group = menuItem.closest('.sidebar-nav, .app-tabbar');
            const was = Array.from(group.querySelectorAll('.active'));
            const icon = menuItem.querySelector('.app-tab-icon i');
            was.forEach((el) => el.classList.remove('active'));
            menuItem.classList.add('active');
            if (icon) icon.classList.replace('ph', 'ph-fill');
            undo = () => {
                menuItem.classList.remove('active');
                if (icon) icon.classList.replace('ph-fill', 'ph');
                was.forEach((el) => el.classList.add('active'));
            };
        }
    });

    window.addEventListener('pageshow', (event) => { if (event.persisted) restore(); });
})();
