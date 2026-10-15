<x-landingPage.navigationAndFooter>
  <!-- HOME-ONLY BLOOD BAG LOADING SCREEN -->
  <div id="bloodlinkLoader" class="bloodbag-loader" role="status" aria-live="polite" aria-label="Preparing BloodLink">
    <div class="bloodbag-loader__skeleton" aria-hidden="true">
      <span class="skeleton-bar skeleton-bar--wide"></span><span class="skeleton-bar skeleton-bar--short"></span>
      <span class="skeleton-card skeleton-card--one"></span><span class="skeleton-card skeleton-card--two"></span><span class="skeleton-card skeleton-card--three"></span>
    </div>
    <div class="bloodbag-loader__scene">
      <div class="bloodbag-loader__brand"><x-brand-mark size="22" style="color:#7A231D;" /> BLOODLINK</div>
      <div class="bloodbag-loader__bag-wrap">
        <svg class="bloodbag-loader__bag" viewBox="0 0 160 230" fill="none" aria-hidden="true">
          <defs><clipPath id="bloodBagClip"><path d="M35 42h90l8 18v127c0 12-8 20-20 20H47c-12 0-20-8-20-20V60l8-18Z"/></clipPath></defs>
          <path class="bloodbag-loader__tube" d="M80 8v34M66 8h28"/>
          <path class="bloodbag-loader__outline" d="M35 42h90l8 18v127c0 12-8 20-20 20H47c-12 0-20-8-20-20V60l8-18Z"/>
          <g clip-path="url(#bloodBagClip)"><rect class="bloodbag-loader__liquid" x="20" y="77" width="120" height="130"/><path class="bloodbag-loader__wave" d="M18 77c22-9 36 8 61-1 24-9 39 8 63-1v20H18Z"/></g>
          <path class="bloodbag-loader__label-line" d="M48 82h64M48 93h38"/>
          <circle class="bloodbag-loader__pulse" cx="80" cy="135" r="22"/><path class="bloodbag-loader__pulse-mark" d="M80 121v28M66 135h28"/>
        </svg>
        <span class="bloodbag-loader__particle bloodbag-loader__particle--one"></span><span class="bloodbag-loader__particle bloodbag-loader__particle--two"></span><span class="bloodbag-loader__particle bloodbag-loader__particle--three"></span>
      </div>
      <p class="bloodbag-loader__label">Preparing care for someone who needs it<span class="bloodbag-loader__dots">…</span></p>
      <div class="bloodbag-loader__progress"><span></span></div>
    </div>
  </div>
  <script>
    (function () {
      var loader = document.getElementById('bloodlinkLoader');
      var loaderKey = 'bloodlinkHomeLoaderSeen';
      var alreadySeen = false;

      try {
        alreadySeen = window.sessionStorage.getItem(loaderKey) === '1';
        if (!alreadySeen) window.sessionStorage.setItem(loaderKey, '1');
      } catch (e) {
        // If storage is unavailable, the loader still works normally for this visit.
      }

      if (alreadySeen) {
        if (loader) loader.remove();
        return;
      }

      // Hero animations + stat counters wait for this to be removed
      var root = document.documentElement;
      root.classList.add('is-loading');

      function dismissHomeLoader() {
        if (!loader || loader.classList.contains('is-done')) return;
        loader.classList.add('is-done');
        root.classList.remove('is-loading');
        document.dispatchEvent(new Event('loader:done'));
        window.setTimeout(function () { if (loader) loader.remove(); }, 700);
      }
      // Let the complete fill-and-pulse sequence finish before fading away.
      window.setTimeout(dismissHomeLoader, 6300); // 5.8s animation + a brief hold
      window.setTimeout(dismissHomeLoader, 8500); // safety fallback for stalled pages

    })();
  </script>
  <!-- HERO -->
  <section class="hero-v2 hero-v3" aria-labelledby="hero-title">

    <!-- background photo + gradient overlays -->
    <div class="hero-v2__media" aria-hidden="true">
      <img src="{{ asset('imgs/hero-img.png') }}" alt="" width="860" height="645" fetchpriority="high" decoding="async">
    </div>
    <div class="hero-v2__veil" aria-hidden="true"></div>

    <!-- sticky-note supply alert (desktop only): the blood type with the least stock, when one is short -->
    @php $shortest = collect($supply)->where(1, '!=', 'Stable')->sortBy(3)->first(); @endphp
    @if ($shortest)
      <div class="hero-v2__alert d-none d-xl-block" aria-hidden="true">
        <span class="hero-v2__alert-pin"></span>
        <span class="hero-v2__alert-eyebrow">{{ $shortest[1] === 'Critical' ? 'Urgent!' : 'Running low' }}</span>
        <span class="hero-v2__alert-type">{{ $shortest[0] }}</span>
        <span class="hero-v2__alert-title">{{ $shortest[1] === 'Critical' ? 'Out of stock' : 'Low supply' }}</span>
        <span class="hero-v2__alert-text">Donors needed</span>
      </div>
    @endif

    <div class="container hero-v2__inner">

      <!-- copy -->
      <div class="hero-v2__content text-center text-lg-start">
        <p class="faq-modern__eyebrow">Help Replenish Blood Supplies</p>

        <h1 id="hero-title" class="hero-v2__title">
          Donate Blood<br>
          <span class="text-brand">Save lives.</span>
        </h1>

        <p class="hero-v2__lead">
          BloodLink connects generous donors with hospitals in need. Your donation can bring hope and healing to those who need it most.
        </p>

        <div class="d-flex gap-3 justify-content-center justify-content-lg-start flex-wrap mb-4">
          <a href="{{ route('register') }}" class="btn btn-brand fw-bold px-4 py-3 rounded-3">Become a Donor</a>
          <a href="{{ route('find-drive') }}" class="btn btn-outline-brand hero-v2__btn-ghost fw-bold px-4 py-3 rounded-3 d-inline-flex align-items-center gap-2">
            Find Donation Drive
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
          </a>
        </div>

        <ul class="hero-v2__trust list-unstyled d-flex flex-wrap gap-3 gap-md-4 justify-content-center justify-content-lg-start mb-0">
          <li>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            Quick eligibility check
          </li>
          <li>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            Quick donation process
          </li>
          <li>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            Safe &amp; guided
          </li>
        </ul>

        <div class="hero-v3__proof" aria-label="BloodLink community impact">
          <div class="hero-v3__proof-avatars" aria-hidden="true"><span>MS</span><span>JR</span><span>AK</span><span>+</span></div>
          <span><strong>Join 1,000+ local volunteers</strong><small>Showing up for the people who need us</small></span>
        </div>
      </div>

      <!-- impact statistics -->
      <div id="stats" class="hero-v2__stats hero-v3__stats">
        <div class="row g-0 text-white">
          <div class="col-6 col-md-3 hero-v2__stat">
            <span class="hero-v2__stat-icon">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C9 7 5 11.5 5 15.5A7 7 0 0 0 19 15.5C19 11.5 15 7 12 2Z"/></svg>
            </span>
            <div>
              <h2 class="hero-stat-number hero-v2__stat-number" data-count="{{ $stats['unitsDonated'] }}">0</h2>
              <p class="hero-v2__stat-label">Units of Blood Donated</p>
            </div>
          </div>
          <div class="col-6 col-md-3 hero-v2__stat">
            <span class="hero-v2__stat-icon">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.5 8.5c0 5-8.5 10.5-8.5 10.5S3.5 13.5 3.5 8.5a4.5 4.5 0 0 1 8.5-2 4.5 4.5 0 0 1 8.5 2z"/></svg>
            </span>
            <div>
              <h2 class="hero-stat-number hero-v2__stat-number" data-count="{{ $stats['livesHelped'] }}">0</h2>
              <p class="hero-v2__stat-label">Lives Helped (est.)</p>
            </div>
          </div>
          <div class="col-6 col-md-3 hero-v2__stat">
            <span class="hero-v2__stat-icon">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4.5" width="18" height="16" rx="2.5"/><line x1="3" y1="10" x2="21" y2="10"/><line x1="8" y1="2.5" x2="8" y2="6.5"/><line x1="16" y1="2.5" x2="16" y2="6.5"/></svg>
            </span>
            <div>
              <h2 class="hero-stat-number hero-v2__stat-number" data-count="{{ $stats['drives'] }}">0</h2>
              <p class="hero-v2__stat-label">Blood Drives</p>
            </div>
          </div>
          <div class="col-6 col-md-3 hero-v2__stat">
            <span class="hero-v2__stat-icon">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8"/><path d="M18.5 14.4c1.9.8 3 2.6 3 5.6"/></svg>
            </span>
            <div>
              <h2 class="hero-stat-number hero-v2__stat-number" data-count="{{ $stats['donors'] }}">0</h2>
              <p class="hero-v2__stat-label">Registered Donors</p>
            </div>
          </div>
        </div>
      </div>

    </div>
  </section>

  <!-- JOIN THE MOVEMENT -->
  <section id="movement" class="sec-v2 sec-v2--movement movement-v3" aria-labelledby="movement-title">

    <!-- background photo (the string; left uncovered so it connects section to section) -->
    <div class="sec-v2__media" aria-hidden="true">
      <img src="{{ asset('imgs/section1.jpg') }}" alt="" width="1276" height="816" loading="lazy" decoding="async">
    </div>

    <div class="container page-inset sec-v2__inner">
      <div class="row g-4 align-items-end mb-5 reveal">
        <div class="col-lg-7 text-center text-lg-start">
          <h2 id="movement-title" class="sec-v2__title mb-0">Join the <span class="text-brand">Movement</span></h2>
        </div>
        <div class="col-lg-5">
          <p class="sec-v2__lead mb-0 text-center text-lg-start">
            Together, we build stronger communities. Be part of the mission — give blood, share life, and inspire others to do the same.
          </p>
        </div>
      </div>

      <div class="row g-4">
        <!-- Give Blood -->
        <div class="col-md-4 reveal">
          <div class="movement-card movement-v3__card">
            <div class="img-placeholder has-photo position-absolute top-0 start-0 w-100 h-100">
              <img src="{{ asset('imgs/portrait-smiling-young-man-giving-260nw-2159253047.jpg') }}" alt="Smiling donor giving blood">
            </div>
            <div class="overlay"></div>
            <span class="movement-card__tag">01</span>
            <div class="card-copy">
              <h3 class="fw-bold h4 mb-2">Give Blood</h3>
              <p class="small mb-3" style="opacity:.9;">Cause a life-saving ripple effect. Every donation counts.</p>
              <a href="#" class="learn-link">
                Learn more
                <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
              </a>
            </div>
          </div>
        </div>

        <!-- Raise Awareness -->
        <div class="col-md-4 reveal">
          <div class="movement-card movement-v3__card">
            <div class="img-placeholder has-photo position-absolute top-0 start-0 w-100 h-100">
              <img src="{{ asset('imgs/volunteers-campaign-blood-donation-three-volunteer-activists-poster-text-donate-137911012.webp') }}" alt="Volunteers campaigning for blood donation">
            </div>
            <div class="overlay"></div>
            <span class="movement-card__tag">02</span>
            <div class="card-copy">
              <h3 class="fw-bold h4 mb-2">Raise Awareness</h3>
              <p class="small mb-3" style="opacity:.9;">Spread the word. Help us educate and inspire others.</p>
              <a href="#" class="learn-link">
                Learn more
                <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
              </a>
            </div>
          </div>
        </div>

        <!-- Volunteer -->
        <div class="col-md-4 reveal">
          <div class="movement-card movement-v3__card">
            <div class="img-placeholder has-photo position-absolute top-0 start-0 w-100 h-100">
              <img src="{{ asset('imgs/patient-smiling-doctor-nurse-working-background-portrait-senior-clinic-49895184.webp') }}" alt="Patient with a smiling doctor and nurse">
            </div>
            <div class="overlay"></div>
            <span class="movement-card__tag">03</span>
            <div class="card-copy">
              <h3 class="fw-bold h4 mb-2">Volunteer</h3>
              <p class="small mb-3" style="opacity:.9;">Donate your time. Support our drives and events.</p>
              <a href="#" class="learn-link">
                Learn more
                <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- WHY DONATE BLOOD -->
  <section id="why-donate" class="sec-v2 sec-v2--why why-v3" aria-labelledby="why-donate-title">

    <!-- background photo (the string; left uncovered so it connects section to section) -->
    <div class="sec-v2__media" aria-hidden="true">
      <img src="{{ asset('imgs/section2.png') }}" alt="" width="1285" height="816" loading="lazy" decoding="async">
    </div>

    <div class="container page-inset sec-v2__inner">
      <div class="row g-4 g-lg-5 align-items-stretch why-v4__row">

        <!-- Why Donate Blood copy + supply pulse -->
        <div class="col-md-6 reveal">
          <h2 id="why-donate-title" class="sec-v2__title sec-v2__title--md mb-3">Why Donate <span class="text-brand">Blood</span></h2>
          <p class="sec-v2__lead mb-4">
            Blood cannot be manufactured — it can only come from generous donors. Every donation ensures patients in emergencies, surgeries, and cancer treatments receive the care they need.
          </p>

          @php
            $tone = ['Stable' => 'success', 'Critical' => 'danger', 'Low' => 'warning'];
          @endphp

          <div class="glass-card supply-card p-4">
            <p class="supply-card__title">Supply pulse</p>
            <p class="small text-secondary mb-3">Units in stock right now across verified blood banks.</p>

            <div class="d-flex flex-column gap-3">
              @foreach ($supply as [$type, $status, $level, $units])
                <div class="d-flex align-items-center gap-3">
                  <span class="small fw-bold" style="width:38px;">{{ $type }}</span>
                  <div class="progress flex-grow-1" style="height:8px;" role="progressbar" aria-label="{{ $type }} supply level" aria-valuenow="{{ $level }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar bg-{{ $tone[$status] }}" style="width:{{ $level }}%;"></div>
                  </div>
                  <span class="small fw-semibold {{ $status === 'Low' ? 'text-warning-emphasis' : 'text-'.$tone[$status] }}" style="width:52px;" title="{{ $units }} unit{{ $units === 1 ? '' : 's' }} in stock">{{ $status }}</span>
                </div>
              @endforeach
            </div>
          </div>
        </div>

        <!-- Give blood, save lives image -->
        <div class="col-md-6 reveal d-flex">
          <div class="img-placeholder has-photo photo-frame position-relative flex-grow-1" style="min-height:22rem;">
            <img src="{{ asset('imgs/360_F_2108496644_TUBCAkB6dngobnRlvSUzmbHX8SIIZ9jG.webp') }}" alt="Donor giving blood">
            <div class="glass-chip" aria-hidden="true">
              <span class="glass-chip__badge">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C9 7 5 11.5 5 15.5A7 7 0 0 0 19 15.5C19 11.5 15 7 12 2Z"/></svg>
              </span>
              <span class="lh-sm">
                <span class="d-block fw-bold small">Up to 3 lives</span>
                <span class="d-block text-secondary" style="font-size:.75rem;">from one donation</span>
              </span>
            </div>
          </div>
        </div>

        <!-- Two donors image -->
        <div class="col-md-6 reveal d-flex">
          <div class="img-placeholder has-photo photo-frame position-relative flex-grow-1" style="min-height:22rem;">
            <img src="{{ asset('imgs/depositphotos_74090765-stock-photo-blood-donation-performed-outdoor.webp') }}" alt="Blood donation taking place outdoors">
            <div class="glass-chip" aria-hidden="true">
              <span class="glass-chip__badge">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
              </span>
              <span class="lh-sm">
                <span class="d-block fw-bold small">About 10-15 minutes</span>
                <span class="d-block text-secondary" style="font-size:.75rem;">for the donation itself</span>
              </span>
            </div>
          </div>
        </div>

        <!-- Who You Help -->
        <div class="col-md-6 d-flex flex-column justify-content-center reveal">
          <h2 class="sec-v2__title sec-v2__title--md mb-3">Who You <span class="text-brand">Help</span></h2>
          <p class="sec-v2__lead mb-4">
            Your gift supports accident victims, mothers during childbirth, children with anemia, and countless others who depend on blood transfusions to survive.
          </p>
          <div class="why-help">
            <div class="why-help__item">
              <div class="help-icon process-icon" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M3 13l2-6a2 2 0 0 1 2-1.4h10a2 2 0 0 1 2 1.4l2 6v5a1 1 0 0 1-1 1h-1a1 1 0 0 1-1-1v-1H6v1a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><circle cx="7" cy="16.5" r="1.5" fill="#fff"/><circle cx="17" cy="16.5" r="1.5" fill="#fff"/></svg></div>
              <div><h3 class="why-help__title">Accident victims</h3><p class="why-help__text">Blood on the shelf when an emergency can't wait.</p></div>
            </div>
            <div class="why-help__item">
              <div class="help-icon process-icon" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="6" r="3"/><path d="M9 11c-3 0-5 2-5 6v2h5v-3a3 3 0 0 1 6 0v3h5v-2c0-4-2-6-5-6z"/><circle cx="12" cy="19.5" r="2"/></svg></div>
              <div><h3 class="why-help__title">Mothers in childbirth</h3><p class="why-help__text">Support for mothers when delivery needs more than expected.</p></div>
            </div>
            <div class="why-help__item">
              <div class="help-icon process-icon" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="6.5" r="3"/><path d="M7 21v-5a5 5 0 0 1 10 0v5z"/></svg></div>
              <div><h3 class="why-help__title">Children with anemia</h3><p class="why-help__text">Transfusions that help young patients regain their strength.</p></div>
            </div>
            <div class="why-help__item">
              <div class="help-icon process-icon" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><circle cx="8" cy="9" r="2.4"/><circle cx="16" cy="9" r="2.4"/><path d="M12 9c-4 0-7 3-7 7v1a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-1c0-4-3-7-7-7z"/></svg></div>
              <div><h3 class="why-help__title">Countless others</h3><p class="why-help__text">Surgery and cancer patients, and anyone who relies on a transfusion to survive.</p></div>
            </div>
          </div>
        </div>

      </div>
    </div>
  </section>

  <!-- ANNOUNCEMENT BAR -->
  <div class="announce-bar announce-v3">
    <div class="container page-inset announce-bar__inner">
      <div class="announce-bar__lead">
        <span class="announce-bar__icon" aria-hidden="true">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7.5-4.6-10-9.1C.5 8.4 2.3 5 5.8 5c2 0 3.4 1.1 4.2 2.4C10.8 6.1 12.2 5 14.2 5c3.5 0 5.3 3.4 3.8 6.9C19.5 16.4 12 21 12 21z"/></svg>
        </span>
        <p class="announce-bar__text">
          <strong>One donation can save up to three lives</strong>
          <span>Be a hero. Donate today.</span>
        </p>
      </div>
      <button type="button" class="announce-bar__btn">
        Learn more
        <svg class="arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
      </button>
    </div>
  </div>

  <!-- ABOUT US -->
  <section id="about" class="container page-inset py-5 my-4 about-v3">
    <div class="row g-5 align-items-center">

      <!-- image -->
      <div class="col-md-6 reveal">
        <div class="img-placeholder has-photo rounded-4" style="height:100%; min-height:100%;">
          <img src="{{ asset('imgs/lets-give-blood-together.webp') }}" alt="Let's give blood together">
        </div>
      </div>

      <!-- copy -->
      <div class="col-md-6 reveal">
        <p class="text-brand fw-bold small mb-2 d-inline-flex align-items-center gap-1" style="letter-spacing:.03em;">
          About Us
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
        </p>
        <h2 class="fw-bold mb-3" style="font-size:2.1rem; line-height:1.25;">Care that starts before the needle and lasts after you leave.</h2>
        <p class="text-secondary mb-4">
          BloodLink is a donation platform built around safety, clarity, and follow-through — so donors feel prepared, patients get help faster, and clinics stay stocked.
        </p>

        <div class="d-flex flex-column gap-3">
          <div class="about-v3__feature">
            <span class="about-v3__feature-number">01</span>
            <div><h3 class="h6 fw-bold mb-1">Safe by design</h3><p class="text-secondary small mb-0">Eligibility checks and prep tips before every appointment.</p></div>
          </div>
          <div class="about-v3__feature">
            <span class="about-v3__feature-number">02</span>
            <div><h3 class="h6 fw-bold mb-1">Clear at every step</h3><p class="text-secondary small mb-0">Simple guidance so you always know what comes next.</p></div>
          </div>
          <div class="about-v3__feature">
            <span class="about-v3__feature-number">03</span>
            <div><h3 class="h6 fw-bold mb-1">Connected care</h3><p class="text-secondary small mb-0">One platform linking donors, drives, and hospitals.</p></div>
          </div>
        </div>
      </div>

    </div>
  </section>

  <!-- HOW BLOOD DONATION WORKS -->
  <section id="how-it-works" class="container page-inset py-5 my-4 how-v3" aria-labelledby="how-title">
    <div class="text-center mb-5 reveal">
      <h2 id="how-title" class="sec-v2__title sec-v2__title--md mb-0">How Blood Donation <span class="text-brand">Works</span></h2>
      <ul class="how-facts" aria-label="At a glance">
        <li><strong>3</strong> steps</li>
        <li><strong>10&ndash;15</strong> minutes to donate</li>
        <li>give again every <strong>{{ config('blood.donation_interval_months') }}</strong> months</li>
      </ul>
    </div>

    <div class="how-panel reveal">
      <!-- soft heart watermark -->
      <svg class="how-panel__mark" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 21s-7.5-4.6-10-9.1C.5 8.4 2.3 5 5.8 5c2 0 3.4 1.1 4.2 2.4C10.8 6.1 12.2 5 14.2 5c3.5 0 5.3 3.4 3.8 6.9C19.5 16.4 12 21 12 21z"/></svg>

      <ol class="how-panel__steps">
      <li class="how-step">
        <span class="how-step__label">Step 01</span>
        <div class="how-step__icon" aria-hidden="true">
          <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6.5 8-6.5" /><path d="M15 18l2.5 2.5L22 15.5"/></svg>
        </div>
        <h3 class="how-step__title">Register</h3>
        <p class="how-step__text">Fill out a quick form and meet our basic requirements</p>
        <span class="how-step__arrow" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></span>
      </li>
      <li class="how-step">
        <span class="how-step__label">Step 02</span>
        <div class="how-step__icon" aria-hidden="true">
          <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14c0-4 3-6 3-6s3 2 3 6a3 3 0 0 1-6 0z"/><path d="M13 15h4a3 3 0 0 0 3-3v-2"/></svg>
        </div>
        <h3 class="how-step__title">Donate</h3>
        <p class="how-step__text">A safe and simple process that takes about 10-15 minutes</p>
        <span class="how-step__arrow" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></span>
      </li>
      <li class="how-step">
        <span class="how-step__label">Step 03</span>
        <div class="how-step__icon" aria-hidden="true">
          <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.5 8.5c0 5-8.5 10.5-8.5 10.5S3.5 13.5 3.5 8.5a4.5 4.5 0 0 1 8.5-2 4.5 4.5 0 0 1 8.5 2z"/><path d="M2 12h4l2-4 3 7 2-5 1.5 2H22"/></svg>
        </div>
        <h3 class="how-step__title">Save Lives</h3>
        <p class="how-step__text">Your donation goes to those who need it most</p>
      </li>
      </ol>
    </div>
  </section>

  <!-- TESTIMONIALS -->
  <section id="testimonials" class="sec-v2 sec-v2--testimonials testimonials-v3" aria-labelledby="testimonials-title">
    <div class="sec-v2__media" aria-hidden="true">
      <img src="{{ asset('imgs/section3.png') }}" alt="" width="1285" height="832" loading="lazy" decoding="async">
    </div>

    <div class="container page-inset sec-v2__inner">
      <div class="row align-items-end g-4 mb-5 reveal">
        <div class="col-lg-7">
          <h2 id="testimonials-title" class="sec-v2__title sec-v2__title--md mb-0">A little kindness can leave a <span class="text-brand">lasting mark.</span></h2>
        </div>
        <div class="col-lg-5">
          <p class="sec-v2__lead mb-0">Behind every donation is a person, a family, and a moment that changed because someone chose to show up.</p>
        </div>
      </div>

      <div id="testimonialSlider" class="testimonial-v3__slider">
        @php
          $testimonials = [
            ['img' => 'portrait-of-smiling-woman-patient-looking-on-webcam-sitting-on-chair-in-waiting-room-of-stomatological-clinic-stomatologist-assistant-typing-on-pc-in-dental-office-while-doctor-working-in-background.webp', 'quote' => 'The blood I received gave my family more time together. I will never forget the donors who made that possible.', 'name' => 'Maria Santos', 'role' => 'Patient & mother', 'tag' => 'Recipient story'],
            ['img' => 'patient-smiling-doctor-nurse-working-background-portrait-senior-clinic-49895184.webp', 'quote' => 'When a patient needs blood, every minute matters. BloodLink helps our team find support when it matters most.', 'name' => 'Dr. Andre Reyes', 'role' => 'Hospital partner', 'tag' => 'Care team story'],
            ['img' => 'positivity-puts-you-in-a-position-of-power.webp', 'quote' => 'Donating felt simple, but knowing it could help someone through their hardest day made it mean everything.', 'name' => 'Leah Morgan', 'role' => 'First-time donor', 'tag' => 'Donor story'],
            ['img' => 'portrait-of-a-smiling-young-businessman.webp', 'quote' => 'After my son’s surgery, a stranger’s generosity gave him a second chance. That gift stays with us every day.', 'name' => 'Daniel Cruz', 'role' => 'Parent & recipient', 'tag' => 'Family story'],
            ['img' => 'its-a-good-day-to-make-some-smart-connections.webp', 'quote' => 'The whole process was calm, clear, and reassuring. I left feeling proud—and ready to come back.', 'name' => 'Nina Patel', 'role' => 'Returning donor', 'tag' => 'Donor story'],
            ['img' => 'run-your-company-with-confidence.webp', 'quote' => 'Our clinic can plan with more confidence because generous donors keep hope moving from one person to the next.', 'name' => 'Elena Walsh', 'role' => 'Clinic coordinator', 'tag' => 'Partner story'],
          ];
        @endphp

        @foreach (array_chunk($testimonials, 2) as $slideIndex => $slide)
          <div class="testimonial-slide {{ $slideIndex === 0 ? 'active' : '' }} row g-4 mb-4">
            @foreach ($slide as $testimonial)
              <div class="col-lg-6">
                <article class="testimonial-v3__card content-card">
                  <div class="testimonial-v3__photo img-placeholder has-photo">
                    <img src="{{ asset('imgs/'.$testimonial['img']) }}" alt="{{ strip_tags($testimonial['name']) }}">
                    <span class="testimonial-v3__tag">{{ $testimonial['tag'] }}</span>
                  </div>
                  <div class="testimonial-v3__body">
                    <span class="testimonial-v3__quote-mark" aria-hidden="true">&ldquo;</span>
                    <p class="testimonial-v3__quote">{{ $testimonial['quote'] }}</p>
                    <div class="testimonial-v3__person">
                      <span class="testimonial-v3__avatar">{{ substr(strip_tags($testimonial['name']), 0, 1) }}</span>
                      <span><strong>{{ $testimonial['name'] }}</strong><small>{{ $testimonial['role'] }}</small></span>
                    </div>
                  </div>
                </article>
              </div>
            @endforeach
          </div>
        @endforeach
      </div>

      <div class="testimonial-v3__controls">
        <p class="small text-secondary mb-0"><span class="text-brand fw-bold">6 voices</span> from our donor community</p>
        <div id="testiDots" class="d-flex align-items-center gap-2" aria-label="Testimonial slides">
          <button type="button" class="testi-dot active" data-slide="0" aria-label="Show testimonial slide 1"></button>
          <button type="button" class="testi-dot" data-slide="1" aria-label="Show testimonial slide 2"></button>
          <button type="button" class="testi-dot" data-slide="2" aria-label="Show testimonial slide 3"></button>
        </div>
      </div>
    </div>
  </section>

  <!-- BECOME A DONOR CTA -->
  <section class="container page-inset pb-5 mb-3">
    <div class="donor-cta reveal content-card">
      <div class="donor-cta__glow" aria-hidden="true"></div>
      <div class="row align-items-center g-4 position-relative">
        <div class="col-lg-7">
          <span class="donor-cta__eyebrow">Your next hour could change someone’s next year</span>
          <h2 class="donor-cta__title">Make your kindness <span>count.</span></h2>
          <p class="donor-cta__copy">Register as a donor today and we’ll help you find a safe, convenient way to give. No pressure—just a simple step toward a stronger community.</p>
          <div class="d-flex flex-wrap align-items-center gap-3">
            <a href="{{ route('register') }}" class="btn btn-light fw-bold rounded-3 px-4 py-3 d-inline-flex align-items-center gap-2 text-brand">
              Become a donor
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </a>
            <span class="donor-cta__note"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 11a8.1 8.1 0 1 1-2.4-5.7"/><polyline points="20 4 20 10 14 10"/></svg> Takes about 2 minutes</span>
          </div>
        </div>
        <div class="col-lg-5">
          <div class="donor-cta__proof">
            <div class="donor-cta__proof-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C9 7 5 11.5 5 15.5A7 7 0 0 0 19 15.5C19 11.5 15 7 12 2Z"/></svg></div>
            <div><strong>One donation can help up to 3 people.</strong><span>Your time, multiplied.</span></div>
          </div>
          <div class="donor-cta__mini-stats">
            <span><strong>25k+</strong> donations</span>
            <span><strong>120</strong> blood drives</span>
          </div>
        </div>
      </div>
    </div>
  </section>



  <!-- BACK TO TOP -->
  <button id="backToTop" type="button" aria-label="Back to top">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="19" x2="12" y2="5"/><polyline points="6 11 12 5 18 11"/></svg>
  </button>

  
  
  
  
  <script>
    // 1. Back-to-top button (the nav shadow is handled by the layout's script)
    const backToTop = document.getElementById('backToTop');
    window.addEventListener('scroll', () => {
      backToTop.classList.toggle('show', window.scrollY > 500);
    }, { passive: true });

    backToTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

    // 2. Scroll-reveal animation
    const revealEls = document.querySelectorAll('.reveal');
    const revealObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('in-view');
          revealObserver.unobserve(entry.target);
        }
      });
    }, { threshold: 0.15 });
    revealEls.forEach(el => revealObserver.observe(el));

    // 3. Animated stat counters
    const statEls = document.querySelectorAll(".hero-stat-number");
    const animateCount = (el) => {
      const target = parseInt(el.dataset.count, 10);
      const duration = 1400;
      const start = performance.now();
      const step = (now) => {
        const progress = Math.min((now - start) / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        const value = Math.round(eased * target);
        el.textContent = value.toLocaleString();
        if (progress < 1) requestAnimationFrame(step);
      };
      requestAnimationFrame(step);
    };
    const statObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          animateCount(entry.target);
          statObserver.unobserve(entry.target);
        }
      });
    }, { threshold: 0.4 });
    const startStats = () => statEls.forEach(el => statObserver.observe(el));
    if (document.documentElement.classList.contains('is-loading')) {
      document.addEventListener('loader:done', startStats, { once: true });
    } else {
      startStats();
    }

    // 4. Testimonial slider
    const slides = document.querySelectorAll('.testimonial-slide');
    const dots = document.querySelectorAll('.testi-dot');
    let activeSlide = 0;
    let sliderTimer;

    function showSlide(i) {
      slides.forEach((s, idx) => s.classList.toggle('active', idx === i));
      dots.forEach((d, idx) => d.classList.toggle('active', idx === i));
      activeSlide = i;
    }

    function startAutoplay() {
      sliderTimer = setInterval(() => showSlide((activeSlide + 1) % slides.length), 6000);
    }

    dots.forEach(dot => {
      dot.addEventListener('click', () => {
        clearInterval(sliderTimer);
        showSlide(parseInt(dot.dataset.slide, 10));
        startAutoplay();
      });
    });

    startAutoplay();
  </script>
  <script>
    // Motion polish: stagger sibling reveals + word-by-word titles
    (() => {
      document.querySelectorAll('.row, .about-original__story-content, .faq-modern__hero .col-lg-7').forEach(group => {
        [...group.children].filter(c => c.classList.contains('reveal'))
          .forEach((c, i) => c.style.setProperty('--fd-delay', Math.min(i, 5) * 100 + 'ms'));
      });
      if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
      document.querySelectorAll('[data-split]').forEach(el => {
        let w = 0;
        el.setAttribute('aria-label', el.textContent.replace(/\s+/g, ' ').trim());
        const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT), nodes = [];
        while (walker.nextNode()) nodes.push(walker.currentNode);
        nodes.forEach(n => {
          if (!n.textContent.trim()) return;
          const frag = document.createDocumentFragment();
          n.textContent.split(/(\s+)/).forEach(part => {
            if (!part) return;
            if (/^\s+$/.test(part)) { frag.append(' '); return; }
            const s = document.createElement('span');
            s.className = 'fd-word'; s.setAttribute('aria-hidden', 'true');
            s.style.setProperty('--w', w++); s.textContent = part; frag.append(s);
          });
          n.replaceWith(frag);
        });
      });
    })();
  </script>
</x-landingPage.navigationAndFooter>