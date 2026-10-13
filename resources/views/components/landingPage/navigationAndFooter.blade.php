<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="BloodLink connects generous blood donors with hospitals in need — register, donate, and help save lives.">
<title>BloodLink — Donate Blood, Save Lives</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 34 34'%3E%3Cpath d='M17 3C9 3 3 8.8 3 16.2c0 8.4 8 12.6 14 14.6 6-2 14-6.2 14-14.6C31 8.8 25 3 17 3Z' fill='%237a231d'/%3E%3Ccircle cx='17' cy='14.5' r='3.4' fill='%23fff'/%3E%3Cpath d='M17 18.2c-3.4 0-6.2 2-6.2 5.6h12.4c0-3.6-2.8-5.6-6.2-5.6Z' fill='%23fff'/%3E%3C/svg%3E">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Caveat:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/landingPage.css') }}">
<noscript><style>.reveal{opacity:1!important;transform:none!important}</style></noscript>

</head>
<body class="marketing">

  <!-- NAVBAR -->
  <nav id="mainNav" class="navbar bg-brand py-3 sticky-top" aria-label="Main navigation">
    <div class="container">
      <a href="{{ url('/') }}" class="navbar-brand d-flex align-items-center gap-2 text-white fw-bold">
        <svg width="32" height="32" viewBox="0 0 34 34" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M17 3C9 3 3 8.8 3 16.2c0 8.4 8 12.6 14 14.6 6-2 14-6.2 14-14.6C31 8.8 25 3 17 3Z" fill="#fff"/>
          <circle cx="17" cy="14.5" r="3.4" fill="#7a231d"/>
          <path d="M17 18.2c-3.4 0-6.2 2-6.2 5.6h12.4c0-3.6-2.8-5.6-6.2-5.6Z" fill="#7a231d"/>
        </svg>
        <span>BLOODLINK</span>
      </a>

      {{-- Hamburger (mobile only) --}}
      <button id="navToggle" class="nav-burger" type="button" aria-controls="navSidebar" aria-expanded="false" aria-label="Open menu">
        <span></span><span></span><span></span>
      </button>

      {{-- Dark backdrop behind the sidebar (mobile only) --}}
      <div id="navOverlay" class="nav-overlay" aria-hidden="true"></div>

      {{-- Desktop: inline links | Mobile: slide-in sidebar --}}
      <div id="navSidebar" class="nav-sidebar" aria-label="Site menu">

        <div class="nav-sidebar-head">
          <span class="d-flex align-items-center gap-2 text-white fw-bold">
            <svg width="26" height="26" viewBox="0 0 34 34" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M17 3C9 3 3 8.8 3 16.2c0 8.4 8 12.6 14 14.6 6-2 14-6.2 14-14.6C31 8.8 25 3 17 3Z" fill="#fff"/>
              <circle cx="17" cy="14.5" r="3.4" fill="#7a231d"/>
              <path d="M17 18.2c-3.4 0-6.2 2-6.2 5.6h12.4c0-3.6-2.8-5.6-6.2-5.6Z" fill="#7a231d"/>
            </svg>
            BLOODLINK
          </span>
          <button id="navClose" class="nav-close" type="button" aria-label="Close menu">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>
          </button>
        </div>

        <ul class="nav-list">

          <li><a href="{{ url('/') }}" class="nav-link-x {{ request()->is('/') ? 'active' : '' }}">Home</a></li>
          <li><a href="{{ route('find-drive') }}" class="nav-link-x {{ request()->routeIs('find-drive') ? 'active' : '' }}">Find Donation Drive</a></li>
          <li><a href="{{ route('about') }}" class="nav-link-x {{ request()->routeIs('about') ? 'active' : '' }}">About</a></li>
          <li><a href="{{ route('faq') }}" class="nav-link-x {{ request()->routeIs('faq') ? 'active' : '' }}">FAQ</a></li>

          {{-- ===== LOG IN dropdown: Donor/Requester, Organization, Admin ===== --}}
          <li class="dropdown auth-dd">
            <button type="button" class="btn btn-login btn-sm fw-semibold rounded-2 px-3 dropdown-toggle" data-dd-toggle aria-expanded="false" aria-haspopup="true">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a5 5 0 1 1 0 10 5 5 0 0 1 0-10Zm0 12c4.4 0 8 2.2 8 5v1H4v-1c0-2.8 3.6-5 8-5Z"/></svg>
              Log In
            </button>
            <ul class="dropdown-menu">
              <li class="dd-label">Log in as</li>
              <li><a class="dropdown-item" href="{{ route('login') }}">
                <span class="dd-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C9 7 5 11.5 5 15.5A7 7 0 0 0 19 15.5C19 11.5 15 7 12 2Z"/></svg></span>
                <span>Donor / Requester<span class="d-block dd-sub">Donate or request blood</span></span>
              </a></li>
              <li><a class="dropdown-item" href="{{ route('login', ['portal' => 'organization']) }}">
                <span class="dd-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M3 21V8l7-5 7 5v2h4v11h-6v-5h-4v5H3Zm4-9h2v2H7v-2Zm6 0h2v2h-2v-2Z"/></svg></span>
                <span>Organization<span class="d-block dd-sub">Hospitals, blood banks &amp; drives</span></span>
              </a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="{{ route('login', ['portal' => 'admin']) }}">
                <span class="dd-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2 4 5v6c0 5 3.4 9.7 8 11 4.6-1.3 8-6 8-11V5l-8-3Zm0 4a3 3 0 1 1 0 6 3 3 0 0 1 0-6Zm0 13.5c-1.9 0-3.6-.9-4.8-2.3.9-1.6 2.7-2.7 4.8-2.7s3.9 1.1 4.8 2.7A6.6 6.6 0 0 1 12 19.5Z"/></svg></span>
                <span>Admin<span class="d-block dd-sub">Platform management</span></span>
              </a></li>
            </ul>
          </li>

          {{-- ===== GET INVOLVED dropdown: Donor/Requester, Organization ===== --}}
          <li class="dropdown auth-dd">
            <button type="button" class="btn btn-cta btn-sm fw-bold rounded-2 px-3 dropdown-toggle" data-dd-toggle aria-expanded="false" aria-haspopup="true">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="#7a231d" style="fill: currentColor;"><path d="M12 2C9 7 5 11.5 5 15.5A7 7 0 0 0 19 15.5C19 11.5 15 7 12 2Z"/></svg>
              Get Involved
            </button>
            <ul class="dropdown-menu">
              <li class="dd-label">Register as</li>
              <li><a class="dropdown-item" href="{{ route('register') }}">
                <span class="dd-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C9 7 5 11.5 5 15.5A7 7 0 0 0 19 15.5C19 11.5 15 7 12 2Z"/></svg></span>
                <span>Donor / Requester<span class="d-block dd-sub">Create a donor account</span></span>
              </a></li>
              <li><a class="dropdown-item" href="{{ Route::has('auth.registerOrganization') ? route('auth.registerOrganization') : '#' }}">
                <span class="dd-icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M3 21V8l7-5 7 5v2h4v11h-6v-5h-4v5H3Zm4-9h2v2H7v-2Zm6 0h2v2h-2v-2Z"/></svg></span>
                <span>Organization<span class="d-block dd-sub">Partner as an organization</span></span>
              </a></li>
            </ul>
          </li>

        </ul>
      </div>
    </div>
  </nav>

  {{ $slot }}

   <!-- FOOTER -->
  <footer class="bg-brand pt-5 pb-4">
    <div class="container">
      <div class="row g-4 pb-4">
        <div class="col-12 col-lg-4">
          <div class="d-flex align-items-center gap-2 mb-3">
            <svg width="28" height="28" viewBox="0 0 34 34" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M17 3C9 3 3 8.8 3 16.2c0 8.4 8 12.6 14 14.6 6-2 14-6.2 14-14.6C31 8.8 25 3 17 3Z" fill="#fff"/>
              <circle cx="17" cy="14.5" r="3.4" fill="#7a231d"/>
              <path d="M17 18.2c-3.4 0-6.2 2-6.2 5.6h12.4c0-3.6-2.8-5.6-6.2-5.6Z" fill="#7a231d"/>
            </svg>
            <span class="text-white fw-bold">BLOODLINK</span>
          </div>
          <p class="text-white-50 small mb-0" style="max-width:26rem;">
            BloodLink connects generous donors with hospitals in need, so patients get help faster and clinics stay stocked.
          </p>
        </div>

        <div class="col-6 col-lg-2">
          <h3 class="text-white small fw-bold text-uppercase mb-3" style="letter-spacing:.04em;">Company</h3>
          <ul class="list-unstyled d-flex flex-column gap-2">
            <li><a href="{{ route('about') }}" class="footer-link small">About Us</a></li>
            <li><a href="{{ route('faq') }}" class="footer-link small">FAQ</a></li>
            <li><a href="{{ route('terms') }}" class="footer-link small">Terms of Service</a></li>
            <li><a href="{{ route('privacy') }}" class="footer-link small">Privacy Policy</a></li>
          </ul>
        </div>

        <div class="col-6 col-lg-3">
          <h3 class="text-white small fw-bold text-uppercase mb-3" style="letter-spacing:.04em;">Get Involved</h3>
          <ul class="list-unstyled d-flex flex-column gap-2">
            <li><a href="{{ route('register') }}" class="footer-link small">Become a Donor</a></li>
            <li><a href="{{ Route::has('auth.registerOrganization') ? route('auth.registerOrganization') : '#' }}" class="footer-link small">Register an Organization</a></li>
          </ul>
          <h3 class="text-white small fw-bold text-uppercase mt-4 mb-3" style="letter-spacing:.04em;">Log In</h3>
          <ul class="list-unstyled d-flex flex-column gap-2">
            <li><a href="{{ route('login') }}" class="footer-link small">Donor / Requester</a></li>
            <li><a href="{{ route('login', ['portal' => 'organization']) }}" class="footer-link small">Organization</a></li>
            <li><a href="{{ route('login', ['portal' => 'admin']) }}" class="footer-link small">Admin</a></li>
          </ul>
        </div>

        <div class="col-12 col-lg-3">
          <h3 class="text-white small fw-bold text-uppercase mb-3" style="letter-spacing:.04em;">Stay Updated</h3>
          <p class="text-white-50 small mb-3">Get news on drives and urgent supply needs.</p>
          <div class="d-flex gap-2">
            <input type="email" class="form-control form-control-sm rounded-2" placeholder="Your email" aria-label="Email address" style="min-width:0; max-width:18rem;">
            <button type="button" class="btn btn-subscribe btn-sm fw-bold rounded-2">Subscribe</button>
          </div>
        </div>
      </div>

      <hr class="border-white-50 opacity-25">

      <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pt-2">
        <p class="text-white-50 small mb-0">© 2026 BloodLink. All rights reserved.</p>
        <div class="d-flex gap-2">
          <a href="#" class="footer-social" aria-label="Facebook"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M13 22v-8h3l.5-4H13V7.5C13 6.4 13.4 6 14.6 6H16V2.2C15.6 2.1 14.4 2 13 2 9.9 2 8 3.9 8 7v3H5v4h3v8h5z"/></svg></a>
          <a href="#" class="footer-social" aria-label="Twitter"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M22 5.9c-.7.3-1.5.6-2.3.7.8-.5 1.5-1.3 1.8-2.3-.8.5-1.7.8-2.6 1a4.1 4.1 0 0 0-7 3.7A11.6 11.6 0 0 1 3.4 4.6a4.1 4.1 0 0 0 1.3 5.5c-.6 0-1.3-.2-1.8-.5v.1c0 2 1.4 3.6 3.3 4a4 4 0 0 1-1.8.1 4.1 4.1 0 0 0 3.8 2.9A8.3 8.3 0 0 1 2 18.4a11.6 11.6 0 0 0 6.3 1.8c7.5 0 11.7-6.3 11.7-11.7v-.5c.8-.6 1.5-1.3 2-2.1z"/></svg></a>
          <a href="#" class="footer-social" aria-label="Instagram"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><rect x="2" y="2" width="20" height="20" rx="5"/><circle cx="12" cy="12" r="4.2" fill="#7a231d"/><circle cx="17.2" cy="6.8" r="1.2" fill="#7a231d"/></svg></a>
        </div>
      </div>
    </div>
  </footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  (function () {
    var nav      = document.getElementById('mainNav');
    var sidebar  = document.getElementById('navSidebar');
    var overlay  = document.getElementById('navOverlay');
    var burger   = document.getElementById('navToggle');
    var closeBtn = document.getElementById('navClose');
    var desktop  = window.matchMedia('(min-width: 992px)');

    /* ---------- Dropdowns (Log In / Get Involved) ---------- */
    function closeDropdowns(except) {
      document.querySelectorAll('.auth-dd .dropdown-menu.show').forEach(function (m) {
        if (m !== except) m.classList.remove('show');
      });
      document.querySelectorAll('.auth-dd [data-dd-toggle]').forEach(function (b) {
        if (b.nextElementSibling !== except) b.setAttribute('aria-expanded', 'false');
      });
    }

    document.querySelectorAll('.auth-dd [data-dd-toggle]').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var menu   = btn.nextElementSibling;
        var isOpen = menu.classList.contains('show');
        closeDropdowns(menu);
        menu.classList.toggle('show', !isOpen);
        btn.setAttribute('aria-expanded', String(!isOpen));
      });
    });

    document.addEventListener('click', function (e) {
      if (!e.target.closest('.auth-dd')) closeDropdowns();
    });

    /* ---------- Mobile sidebar ---------- */
    function openSidebar() {
      sidebar.classList.add('open');
      overlay.classList.add('open');
      burger.classList.add('is-open');
      burger.setAttribute('aria-expanded', 'true');
      burger.setAttribute('aria-label', 'Close menu');
      document.body.classList.add('nav-locked');
      sidebar.setAttribute('role', 'dialog');
      sidebar.setAttribute('aria-modal', 'true');
      closeBtn.focus({ preventScroll: true });
    }

    // keepLock === true -> slide the menu away but keep the page scroll-locked
    // (used when a link is clicked, so the scrollbar doesn't flash back before the next page loads)
    function unlockScroll() { document.body.classList.remove('nav-locked'); }

    function closeSidebar(keepLock) {
      sidebar.classList.remove('open');
      overlay.classList.remove('open');
      burger.classList.remove('is-open');
      burger.setAttribute('aria-expanded', 'false');
      burger.setAttribute('aria-label', 'Open menu');
      sidebar.removeAttribute('role');
      sidebar.removeAttribute('aria-modal');
      if (keepLock === true) window.setTimeout(unlockScroll, 3000); // safety net if navigation never happens
      else unlockScroll();
      closeDropdowns();
    }

    burger.addEventListener('click', function () {
      sidebar.classList.contains('open') ? closeSidebar() : openSidebar();
    });
    // Closing by the X / backdrop hands focus back to the hamburger button
    closeBtn.addEventListener('click', function () { closeSidebar(); burger.focus(); });
    overlay.addEventListener('click', function () { closeSidebar(); burger.focus(); });

    // Keep Tab / Shift+Tab inside the open menu (don't wander into the page behind it)
    document.addEventListener('keydown', function (e) {
      if (e.key !== 'Tab' || !sidebar.classList.contains('open')) return;
      var items = Array.prototype.filter.call(
        sidebar.querySelectorAll('a[href], button:not([disabled])'),
        function (el) { return el.offsetParent !== null; }
      );
      if (!items.length) return;
      var first = items[0], last = items[items.length - 1];
      if (!sidebar.contains(document.activeElement) ||
          (e.shiftKey && document.activeElement === first)) { e.preventDefault(); (e.shiftKey ? last : first).focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    });

    // Close after choosing a page link. If the click really navigates away, keep the
    // scroll lock until the new page replaces this one (no scrollbar flash / layout jump).
    sidebar.querySelectorAll('a[href]').forEach(function (a) {
      a.addEventListener('click', function (e) {
        var leaving = !e.defaultPrevented && e.button === 0 &&
                      !e.metaKey && !e.ctrlKey && !e.shiftKey && !e.altKey &&
                      a.target !== '_blank' && a.getAttribute('href') !== '#';
        closeSidebar(leaving);
      });
    });

    // Coming back via the browser's Back button can restore this page from cache: reset the menu
    window.addEventListener('pageshow', function (e) { if (e.persisted) closeSidebar(); });

    // Esc closes dropdowns first, then the sidebar
    document.addEventListener('keydown', function (e) {
      if (e.key !== 'Escape') return;
      if (document.querySelector('.auth-dd .dropdown-menu.show')) closeDropdowns();
      else if (sidebar.classList.contains('open')) { closeSidebar(); burger.focus(); }
    });

    // Resizing up to desktop resets everything (no stuck overlay / scroll lock)
    var onBreakpoint = function (e) {
      sidebar.classList.add('no-anim');                 // stop the menu sliding/flashing while resizing
      if (e.matches) closeSidebar();
      requestAnimationFrame(function () { requestAnimationFrame(function () { sidebar.classList.remove('no-anim'); }); });
    };
    if (desktop.addEventListener) desktop.addEventListener('change', onBreakpoint);
    else desktop.addListener(onBreakpoint);

    /* ---------- Shadow on scroll (uses .nav-scrolled from landingPage.css) ---------- */
    function onScroll() { nav.classList.toggle('nav-scrolled', window.scrollY > 8); }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  })();
</script>
@stack('scripts')
</body>
</html>