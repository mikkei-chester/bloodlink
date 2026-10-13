<x-guest-layout>
    <link rel="stylesheet" href="{{ asset('css/landingPage.css') }}">
    {{-- Same typeface as the Find a Drive page (Plus Jakarta Sans) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <style>
        .auth-shell,
        .auth-shell button, .auth-shell input, .auth-shell select, .auth-shell textarea,
        .wz-location-modal, .wz-location-modal button, .wz-location-modal input {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
        }
        .auth-shell h1, .auth-shell h2, .auth-shell h3,
        .wz-location-modal h2 { letter-spacing: -0.015em; }
    </style>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

    <style>
        /* ==========================================================================
           Organization registration — RIGHT PANEL (fixed one-screen, no scrolling)
           Same look, tidier scale. Spacing and field heights are tied to the window
           height with clamp(), so it breathes on tall screens and tightens on short
           ones instead of scrolling. Scoped to this page.
           ========================================================================== */
        .auth-shell.org-register-page {
            --g: clamp(.45rem, 1.6vh, 1rem);          /* standard gap between fields   */
            --ctl: clamp(2.25rem, 4.8vh, 2.7rem);     /* input / select height         */
            --pad: clamp(.55rem, 1.6vh, 1.1rem);      /* padding inside grouped panels */
        }

        /* 90% view of the FORM only (desktop) ------------------------------------
           Only the right-hand form card is scaled, like zooming that side to 90%.
           The left brand panel is untouched. Change --pz to tune it (1 = off). */
        @media (min-width: 992px) {
            .auth-shell.org-register-page .auth-register-card { --pz: .9; zoom: var(--pz); }
        }

        /* Panel + card ------------------------------------------------------- */
        .auth-shell.org-register-page .auth-form-panel--register {
            height: 100vh; height: calc(100dvh / var(--pz, 1)); min-height: 0;
            padding: clamp(.9rem, 2.8vh, 2rem) clamp(1.5rem, 3.5vw, 3rem);
            align-items: center;
            overflow: hidden !important;
        }
        .auth-shell.org-register-page .auth-register-card {
            width: 100%; max-width: 38rem; max-height: none;
            margin: auto; padding-block: 0;
        }
        .auth-shell.org-register-page .auth-register-card .wz-step { max-height: none; }

        /* Header ------------------------------------------------------------- */
        .auth-shell.org-register-page .wz-chip { margin-bottom: clamp(.35rem, 1.2vh, .75rem); font-size: .7rem; }
        .auth-shell.org-register-page .auth-register-card #wzStepTitle {
            margin-bottom: .3rem !important;
            font-size: clamp(1.3rem, 2.9vh, 1.65rem); line-height: 1.2;
        }
        .auth-shell.org-register-page .auth-register-card #wzStepSub {
            margin-bottom: var(--g) !important;
            font-size: .88rem; line-height: 1.4;
        }
        .auth-shell.org-register-page .wz-progress { margin-bottom: calc(var(--g) * 1.25); }
        .auth-shell.org-register-page .alert { padding: .6rem .9rem; margin-bottom: var(--g); font-size: .82rem; }

        /* Labels: neutral, and they stay neutral when a field is focused -------- */
        .auth-shell.org-register-page .auth-register-card .form-label,
        .auth-shell.org-register-page .auth-register-card legend.form-label {
            margin-bottom: .35rem;
            font-size: .78rem; font-weight: 600 !important; letter-spacing: 0;
            color: var(--text-primary);
        }
        .auth-shell.org-register-page .auth-form-panel .mb-3:focus-within .form-label,
        .auth-shell.org-register-page .auth-form-panel .mb-2:focus-within .form-label,
        .auth-shell.org-register-page .auth-form-panel .form-label:focus-within,
        .auth-shell.org-register-page .auth-form-panel :focus-within > .form-label {
            color: var(--text-primary);
        }

        /* Fields ------------------------------------------------------------- */
        .auth-shell.org-register-page .auth-register-card .form-control,
        .auth-shell.org-register-page .auth-register-card .form-select {
            min-height: var(--ctl); padding: .45rem .85rem;
            font-size: .88rem; line-height: 1.4; border-radius: .7rem;
        }
        .auth-shell.org-register-page .auth-register-card .input-icon-group .form-control { padding-left: 2.6rem; }
        .auth-shell.org-register-page .auth-register-card .input-icon-group:has(.toggle-password) .form-control { padding-right: 3rem !important; }
        .auth-shell.org-register-page .auth-register-card textarea.form-control { min-height: 0; resize: none; }
        .auth-shell.org-register-page .auth-register-card .form-control::placeholder { color: var(--text-muted); }

        /* Step 1 ------------------------------------------------------------- */
        .auth-shell.org-register-page .wz-step .row.g-3 { --bs-gutter-x: .9rem; --bs-gutter-y: var(--g); }
        .auth-shell.org-register-page .wz-profile-grid { margin-bottom: var(--g); }
        .auth-shell.org-register-page .wz-step[data-step="1"] > .mb-3 { margin-bottom: 0 !important; }
        .auth-shell.org-register-page .wz-storage-question { margin-top: var(--g); margin-bottom: 0 !important; }
        .auth-shell.org-register-page .wz-storage-question legend { margin-bottom: .4rem !important; }
        .auth-shell.org-register-page .wz-storage-question .row { --bs-gutter-x: .75rem; --bs-gutter-y: .6rem; }
        .auth-shell.org-register-page .wz-storage-question .wz-choice { padding: .6rem .8rem; gap: .6rem; border-radius: .8rem; }
        .auth-shell.org-register-page .wz-storage-question .wz-choice span { gap: .12rem; font-size: .86rem; }
        .auth-shell.org-register-page .wz-storage-question .wz-choice small { font-size: .72rem; line-height: 1.35; }

        /* Step 2 ------------------------------------------------------------- */
        .auth-shell.org-register-page .wz-location-layout { gap: var(--g); }
        .auth-shell.org-register-page .wz-location-details,
        .auth-shell.org-register-page .wz-upload-section,
        .auth-shell.org-register-page .wz-soft-panel { padding: var(--pad) calc(var(--pad) * 1.1); border-radius: .9rem; }
        .auth-shell.org-register-page .wz-location-details { gap: var(--g); }
        .auth-shell.org-register-page .wz-location-combined .wz-location-map-panel { padding: 0; border: 0; background: none; }
        .auth-shell.org-register-page .wz-location-combined { gap: .75rem 1rem; }
        .auth-shell.org-register-page .wz-location-combined .wz-location-map-panel { gap: .4rem; }
        .auth-shell.org-register-page .wz-location-copy .wz-location-pin-label { margin: 0 0 .15rem; font-size: .82rem; }
        .auth-shell.org-register-page .wz-section-heading { margin: 0 0 .15rem; font-size: .88rem; }
        .auth-shell.org-register-page .wz-section-subheading { margin: 0 0 .5rem; font-size: .75rem; line-height: 1.35; }
        .auth-shell.org-register-page .wz-location-copy .wz-section-subheading { margin-bottom: 0; }
        .auth-shell.org-register-page .wz-location-controls { gap: .45rem; }
        .auth-shell.org-register-page .wz-location-selection { gap: .6rem; padding: .5rem .65rem; }
        .auth-shell.org-register-page .wz-location-selection__icon { flex-basis: 2.1rem; width: 2.1rem; height: 2.1rem; }
        .auth-shell.org-register-page .wz-location-selection__copy { gap: .12rem; }
        .auth-shell.org-register-page .wz-location-selection__copy strong { font-size: .82rem; }
        .auth-shell.org-register-page .wz-location-selection__copy span { font-size: .72rem; }
        .auth-shell.org-register-page .wz-location-open { gap: .45rem; padding: .5rem .8rem; font-size: .84rem; }
        .auth-shell.org-register-page .wz-hint { margin-top: .35rem; font-size: .74rem; line-height: 1.4; }
        .auth-shell.org-register-page .wz-location-map-panel > .wz-hint { margin: .1rem 0 0; }
        .auth-shell.org-register-page .wz-coordinate-fallback { padding: .6rem .75rem; font-size: .8rem; }
        .auth-shell.org-register-page .wz-facility-fields { display: grid; gap: calc(var(--g) * .8) .8rem; }
        .auth-shell.org-register-page .wz-facility-fields .form-label { margin-bottom: .3rem; font-size: .78rem; }
        .auth-shell.org-register-page .wz-facility-fields .form-control { min-height: var(--ctl); padding: .45rem .85rem; font-size: .88rem; }
        .auth-shell.org-register-page .wz-upload-section { gap: 1rem; margin-top: var(--g); }
        .auth-shell.org-register-page .rf-file { padding: clamp(.45rem, 1.3vh, .8rem) .9rem; }
        .auth-shell.org-register-page .rf-file svg { width: 22px; height: 22px; }
        .auth-shell.org-register-page .rf-file-name { font-size: .84rem; }
        .auth-shell.org-register-page .rf-file-hint { margin-top: .1rem; font-size: .74rem; }

        /* Step 3 ------------------------------------------------------------- */
        .auth-shell.org-register-page .wz-account-grid,
        .auth-shell.org-register-page .wz-password-grid { gap: var(--g) .9rem; }
        .auth-shell.org-register-page .wz-step[data-step="3"] .wz-password-grid { margin-top: var(--g); }
        .auth-shell.org-register-page .wz-step[data-step="3"] .form-label { margin-bottom: .35rem; }
        .auth-shell.org-register-page .wz-step[data-step="3"] .wz-callout { margin-top: calc(var(--g) * 1.2); padding: .7rem .9rem; font-size: .8rem; line-height: 1.45; }
        .auth-shell.org-register-page #pwMismatch { margin-top: .4rem; font-size: .76rem; }

        /* Step 4 ------------------------------------------------------------- */
        .auth-shell.org-register-page .wz-review-grid { gap: calc(var(--g) * .8); }
        .auth-shell.org-register-page .wz-review-card { padding: var(--pad) calc(var(--pad) * 1.1); }
        .auth-shell.org-register-page .wz-review-head { margin-bottom: .3rem; }
        .auth-shell.org-register-page .wz-review-card h6 { font-size: .9rem; }
        .auth-shell.org-register-page .wz-edit { font-size: .78rem; }
        .auth-shell.org-register-page .wz-review-row { padding: clamp(.18rem, .7vh, .4rem) 0; font-size: .82rem; }
        .auth-shell.org-register-page .wz-review-row .k { min-width: 38%; }
        .auth-shell.org-register-page .wz-step[data-step="4"] .form-check { margin-top: var(--g); margin-bottom: 0 !important; }
        .auth-shell.org-register-page .wz-step[data-step="4"] .form-check-label { font-size: .8rem; line-height: 1.4; }

        /* Navigation + footer link -------------------------------------------- */
        .auth-shell.org-register-page .wz-step .wz-nav,
        .auth-shell.org-register-page .wz-step[data-step] > .wz-nav {
            flex-wrap: wrap; gap: .6rem; margin-top: calc(var(--g) * 1.2); padding-top: calc(var(--g) * 1.1);
            border-top: 1px solid #f0e2df;
        }
        .auth-shell.org-register-page .wz-step[data-step] .wz-nav > .btn {
            min-height: clamp(2.2rem, 4.8vh, 2.6rem); padding: .45rem 1.25rem !important; font-size: .86rem; line-height: 1.2;
        }
        .auth-shell.org-register-page #orgForm + p { margin-top: calc(var(--g) * 1.1) !important; font-size: .8rem; }

        /* Wider screens: facility fields in two columns ---------------------------- */
        @media (min-width: 576px) {
            .auth-shell.org-register-page .wz-facility-fields { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .auth-shell.org-register-page .wz-facility-fields > div:last-child { grid-column: 1 / -1; }
        }

        /* Short windows: drop the secondary helper lines instead of scrolling -------- */
        @media (max-height: 780px) and (max-width: 991.98px), (max-height: 700px) and (min-width: 992px) {
            .auth-shell.org-register-page .wz-section-subheading,
            .auth-shell.org-register-page .wz-location-map-panel > .wz-hint { display: none; }
        }
        @media (max-height: 680px) and (max-width: 991.98px), (max-height: 660px) and (min-width: 992px) {
            .auth-shell.org-register-page .auth-register-card #wzStepSub { display: none; }
            .auth-shell.org-register-page .wz-storage-question .wz-choice small { display: none; }
            .auth-shell.org-register-page .wz-step[data-step="3"] .wz-callout { display: none; }
        }

        /* Phones: one column, still no scrolling ---------------------------------- */
        @media (max-width: 575.98px) {
            .auth-shell.org-register-page .auth-form-panel--register { padding: .75rem 1.1rem; }
            .auth-shell.org-register-page .auth-form-panel .auth-card::before { inset: -.6rem -.6rem; }
            .auth-shell.org-register-page .wz-step[data-step="1"] > .row.g-3 { --bs-gutter-x: .75rem; --bs-gutter-y: .6rem; }
            .auth-shell.org-register-page .wz-step[data-step="1"] > .row.g-3 .form-label { font-size: .76rem; line-height: 1.3; }
            .auth-shell.org-register-page .wz-step[data-step="1"] > .row.g-3 .form-control,
            .auth-shell.org-register-page .wz-step[data-step="1"] > .row.g-3 .form-select { font-size: .86rem; }
            .auth-shell.org-register-page .wz-facility-fields { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .auth-shell.org-register-page .wz-upload-section { grid-template-columns: minmax(0, 1fr); gap: .5rem; }
            .auth-shell.org-register-page .wz-review-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .auth-shell.org-register-page .wz-review-grid .wz-review-row { gap: .3rem; font-size: .7rem; }
            .auth-shell.org-register-page .wz-review-grid .wz-review-card { padding: .5rem .6rem; }
            .auth-shell.org-register-page .wz-step[data-step] .wz-nav > .btn { padding: .4rem .8rem !important; font-size: .8rem; }
        }
    </style>



<div class="auth-shell org-register-page">

        <!-- LEFT BRAND PANEL + STEPPER -->
        <aside class="auth-brand auth-brand--redesign auth-brand--register col-lg-5 d-none d-lg-flex" aria-labelledby="registerBrandHeadline">
            <div class="auth-brand__media" aria-hidden="true">
                <img src="{{ asset('imgs/hero-img.png') }}" alt="" width="860" height="645" decoding="async">
            </div>
            <div class="auth-brand__orb auth-brand__orb--top" aria-hidden="true"></div>
            <div class="auth-brand__orb auth-brand__orb--bottom" aria-hidden="true"></div>
            <div class="auth-brand__grid" aria-hidden="true"></div>

            <a href="{{ url('/') }}" class="auth-brand__logo text-white text-decoration-none">
                <span class="auth-brand__logo-mark" aria-hidden="true">
                    <svg width="32" height="32" viewBox="0 0 34 34" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M17 3C9 3 3 8.8 3 16.2c0 8.4 8 12.6 14 14.6 6-2 14-6.2 14-14.6C31 8.8 25 3 17 3Z" fill="#fff"/>
                        <circle cx="17" cy="14.5" r="3.4" fill="#7a231d"/>
                        <path d="M17 18.2c-3.4 0-6.2 2-6.2 5.6h12.4c0-3.6-2.8-5.6-6.2-5.6Z" fill="#7a231d"/>
                    </svg>
                </span>
                <span>BLOODLINK</span>
            </a>

            <div class="auth-brand__content auth-brand__content--register">
                <span class="auth-brand__eyebrow"><span class="auth-brand__live-dot"></span> Your next act of care starts here</span>
                <h1 id="registerBrandHeadline">Give a little.<br>Connect more care.</h1>
                <p id="registerBrandSubtext">Create your organization profile and help patients reach trusted blood resources faster.</p>
            </div>

            <div class="wz-stepper">
                <div class="wz-side-item is-active" data-side="1" data-goto="1" role="button" tabindex="0" aria-label="Go to step 1">
                    <span class="wz-side-num"><span class="num">1</span>
                    </span>
                    <div><p class="wz-side-title">Organization Profile</p><p class="wz-side-sub">Profile, contacts &amp; storage</p></div>
                </div>
                <div class="wz-side-item" data-side="2" data-goto="2" role="button" tabindex="0" aria-label="Go to step 2">
                    <span class="wz-side-num"><span class="num">2</span>
                    </span>
                    <div><p class="wz-side-title">Location &amp; Facility</p><p class="wz-side-sub">Map, city &amp; facility details</p></div>
                </div>
                <div class="wz-side-item" data-side="3" data-goto="3" role="button" tabindex="0" aria-label="Go to step 3">
                    <span class="wz-side-num"><span class="num">3</span>
                    </span>
                    <div><p class="wz-side-title">Account Setup</p><p class="wz-side-sub">Secure login credentials</p></div>
                </div>
                <div class="wz-side-item" data-side="4" data-goto="4" role="button" tabindex="0" aria-label="Go to step 4">
                    <span class="wz-side-num"><span class="num">4</span>
                    </span>
                    <div><p class="wz-side-title">Review &amp; Submit</p><p class="wz-side-sub">Confirm registration</p></div>
                </div>
            </div>

            <div class="auth-brand__register-quote">
                <span class="auth-brand__quote-mark">“</span>
                <p>Every facility connected means faster help for the patients who need it most.</p>
            </div>

            <div class="auth-brand__footer"><span>BloodLink community</span><span class="auth-brand__footer-line"></span><span>&copy; {{ date('Y') }}</span></div>
        </aside>

        <!-- RIGHT FORM PANEL -->
        <div class="auth-form-panel auth-form-panel--register col-lg-7 col-12">
            <div class="auth-card auth-register-card">

                <a href="{{ url('/') }}" class="d-lg-none d-flex align-items-center gap-2 fw-bold text-decoration-none mb-3 justify-content-center">
                    <svg width="30" height="30" viewBox="0 0 34 34" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M17 3C9 3 3 8.8 3 16.2c0 8.4 8 12.6 14 14.6 6-2 14-6.2 14-14.6C31 8.8 25 3 17 3Z" fill="#7a231d"/>
                        <circle cx="17" cy="14.5" r="3.4" fill="#fff"/>
                        <path d="M17 18.2c-3.4 0-6.2 2-6.2 5.6h12.4c0-3.6-2.8-5.6-6.2-5.6Z" fill="#fff"/>
                    </svg>
                    <span class="text-brand">{{ strtoupper(config('app.name', 'BloodLink')) }}</span>
                </a>

                <span class="wz-chip" id="wzStepChip">Step 1 of 4</span>
                <h2 class="fw-bold mb-1" id="wzStepTitle">Organization Profile</h2>
                <p class="text-secondary mb-3" id="wzStepSub">Let's start with your organization's basic information.</p>

                <div class="wz-progress" role="progressbar" aria-label="Organization registration progress" aria-valuemin="1" aria-valuemax="4" aria-valuenow="1"><div id="wzProgressBar"></div></div>

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <strong>Please fix the following:</strong>
                        <ul class="mb-0 mt-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="orgForm" method="POST" action="{{ route('auth.registerOrganization') }}" enctype="multipart/form-data" novalidate>
                    @csrf

                    <!-- STEP 1: ORGANIZATION PROFILE -->
                    <div class="wz-step" data-step="1">
                        <div class="row g-3 wz-profile-grid">
                            <div class="col-12">
                                <label for="org_name" class="form-label small fw-semibold">Organization name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="org_name" name="name" value="{{ old('name') }}" placeholder="e.g. Cebu General Hospital" required autofocus>
                            </div>

                            <div class="col-md-6">
                                <label for="type" class="form-label small fw-semibold">Organization type <span class="text-danger">*</span></label>
                                <select id="type" name="type" class="form-select" required>
                                    <option value="" disabled {{ old('type') ? '' : 'selected' }}>Select type</option>
                                    <option value="hospital"   {{ old('type') == 'hospital'   ? 'selected' : '' }}>Hospital</option>
                                    <option value="blood_bank" {{ old('type') == 'blood_bank' ? 'selected' : '' }}>Blood Bank</option>
                                    <option value="ngo"        {{ old('type') == 'ngo'        ? 'selected' : '' }}>NGO / Charity</option>
                                    <option value="other"      {{ old('type') == 'other'      ? 'selected' : '' }}>Other</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="phone" class="form-label small fw-semibold">Contact number <span class="text-danger">*</span></label>
                                <div class="input-icon-group">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.9.7 2.7a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.4-1.4a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.8 2z"/></svg>
                                    <input type="tel" class="form-control" id="phone" name="phone" value="{{ old('phone') }}" placeholder="0917 123 4567 or (082) 123 4567" required>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="representative" class="form-label small fw-semibold">Organization representative <span class="text-danger">*</span></label>
                                <input id="representative" type="text" class="form-control" name="representative" value="{{ old('representative') }}" placeholder="Enter full name" required>
                                <x-input-error :messages="$errors->get('representative')" class="mt-2" />
                            </div>

                            <div class="col-md-6">
                                <label for="position" class="form-label small fw-semibold">Position / role <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="position" name="position" value="{{ old('position') }}" placeholder="e.g. Medical Director" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label small fw-semibold">Organization description <span class="text-secondary fw-normal">(optional)</span></label>
                            <textarea class="form-control" id="description" name="description" rows="3" placeholder="Services, capacity, and the community you serve">{{ old('description') }}</textarea>
                        </div>

                        <fieldset class="mb-3 wz-storage-question border-0 p-0">
                            <legend class="form-label small fw-semibold mb-2">Own blood storage facility? <span class="text-danger">*</span></legend>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="wz-choice">
                                        <input type="radio" name="has_blood_storage" value="yes" @checked(old('has_blood_storage') === 'yes') required>
                                        <span><strong>Yes, we do</strong><small>We'll ask for facility details in the next step.</small></span>
                                    </label>
                                </div>
                                <div class="col-6">
                                    <label class="wz-choice">
                                        <input type="radio" name="has_blood_storage" value="no" @checked(old('has_blood_storage') === 'no')>
                                        <span><strong>No, not yet</strong><small>No facility details will be needed.</small></span>
                                    </label>
                                </div>
                            </div>
                        </fieldset>

                        <div class="wz-nav">
                            <button type="button" class="btn btn-brand fw-bold px-4 py-2 rounded-3 ms-auto" data-next="2">Next: Location &amp; Facility &rarr;</button>
                        </div>
                    </div>

                    <!-- STEP 2: LOCATION & FACILITY -->
                    <div class="wz-step d-none" data-step="2">
                        <div class="wz-location-layout">
                            <section class="wz-location-details wz-location-combined" aria-labelledby="locationMapHeading">
                                <div class="wz-location-map-panel">
                                    <div class="wz-location-copy">
                                        <h3 class="form-label small fw-semibold wz-location-pin-label" id="locationMapHeading">Location pin <span class="text-danger">*</span></h3>
                                        <p class="wz-section-subheading">Set a precise pin for your organization.</p>
                                    </div>
                                    <div class="wz-location-controls">
                                        <div class="wz-location-selection" aria-live="polite">
                                            <span class="wz-location-selection__icon" aria-hidden="true">
                                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                                            </span>
                                            <span class="wz-location-selection__copy">
                                                <strong id="selectedLocationTitle">No pin yet</strong>
                                                <span id="selectedLocationCoordinates">Choose a point on the map.</span>
                                            </span>
                                        </div>
                                        <button type="button" class="btn btn-brand fw-bold rounded-3 wz-location-open" id="openLocationPicker" aria-haspopup="dialog" aria-controls="locationPickerModal" aria-expanded="false">
                                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                                            <span id="locationPickerButtonText">Choose pin</span>
                                        </button>
                                    </div>
                                    <p class="wz-hint" id="locationSelectionHint">Required. Select “Use this location” in the map to save your pin.</p>
                                    <div class="wz-coordinate-fallback d-none" id="coordinateFallback">
                                        <p class="small mb-2">Map unavailable? Enter the coordinates directly.</p>
                                        <div class="row g-2">
                                            <div class="col-6"><label class="visually-hidden" for="latitudeFallback">Latitude</label><input class="form-control form-control-sm" id="latitudeFallback" inputmode="decimal" placeholder="Latitude" aria-label="Latitude"></div>
                                            <div class="col-6"><label class="visually-hidden" for="longitudeFallback">Longitude</label><input class="form-control form-control-sm" id="longitudeFallback" inputmode="decimal" placeholder="Longitude" aria-label="Longitude"></div>
                                        </div>
                                    </div>
                                    <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude') }}">
                                    <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude') }}">
                                </div>
                                <div class="wz-location-field">
                                    <label for="city" class="form-label small fw-semibold">City <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="city" name="city" value="{{ old('city') }}" placeholder="e.g. Cebu City" required>
                                </div>
                            </section>

                            <div class="wz-soft-panel d-none" id="storageDetails" aria-labelledby="facilityDetailsHeading">
                                <h3 class="wz-section-heading" id="facilityDetailsHeading">Storage facility</h3>
                                <p class="wz-section-subheading">Required because you selected “Yes” in Step 1.</p>
                                <div class="wz-facility-fields">
                                    <div>
                                        <label for="facility_name" class="form-label small fw-semibold">Facility name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="facility_name" name="facility_name" value="{{ old('facility_name') }}" placeholder="Name">
                                    </div>
                                    <div>
                                        <label for="facility_type" class="form-label small fw-semibold">Facility type <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="facility_type" name="facility_type" value="{{ old('facility_type') }}" placeholder="Blood bank">
                                    </div>
                                    <div>
                                        <label for="facility_address" class="form-label small fw-semibold">Facility address <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="facility_address" name="facility_address" value="{{ old('facility_address') }}" placeholder="Complete address">
                                    </div>
                                    <div>
                                        <label for="facility_contact" class="form-label small fw-semibold">Facility contact number <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="facility_contact" name="facility_contact" value="{{ old('facility_contact') }}" placeholder="+63 900 000 0000">
                                    </div>
                                    <div>
                                        <label for="facility_person" class="form-label small fw-semibold">Facility contact person <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="facility_person" name="facility_person" value="{{ old('facility_person') }}" placeholder="Full name">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <section class="wz-upload-section" aria-labelledby="verificationHeading">
                            <div class="wz-upload-copy">
                                <h3 class="wz-section-heading" id="verificationHeading">Verification document</h3>
                                <p class="wz-section-subheading">Upload proof of registration, accreditation, or official status.</p>
                            </div>
                            <label class="rf-file">
                                <input type="file" id="verification_document" name="verification_document" accept=".pdf,.jpg,.jpeg,.png" required>
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#a63a2e" stroke-width="1.6" aria-hidden="true"><path d="M12 16V4m0 0 4 4m-4-4L8 8"/><path d="M4 15v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/></svg>
                                <div class="rf-file-name">Upload a verification document</div>
                                <div class="rf-file-hint">PDF, JPG, or PNG · Max 5MB</div>
                            </label>
                        </section>

                        <div class="wz-nav">
                            <button type="button" class="btn btn-outline-secondary fw-bold px-4 py-2 rounded-3" data-back="1">&larr; Back</button>
                            <button type="button" class="btn btn-brand fw-bold px-4 py-2 rounded-3 ms-auto" data-next="3">Next: Account Setup &rarr;</button>
                        </div>
                    </div>

                    <!-- STEP 3: ACCOUNT SETUP -->
                    <div class="wz-step d-none" data-step="3">
                        <div class="wz-account-grid">
                            <div>
                                <label for="account_name" class="form-label small fw-semibold">Account holder name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="account_name" name="account_name" value="{{ old('account_name') }}" placeholder="Full name" required>
                            </div>
                            <div>
                                <label for="account_email" class="form-label small fw-semibold">Account email <span class="text-danger">*</span></label>
                                <div class="input-icon-group">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                                    <input type="email" class="form-control" id="account_email" name="account_email" value="{{ old('account_email') }}" placeholder="name@organization.org" required>
                                </div>
                            </div>
                        </div>

                        <div class="wz-password-grid">
                            <div>
                                <label for="password" class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
                                <div class="input-icon-group position-relative">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                                    <input id="password" type="password" class="form-control" name="password" placeholder="Create a password" required minlength="8" autocomplete="new-password">
                                    <button type="button" class="toggle-password" aria-label="Show password" aria-pressed="false">
                                        <svg class="eye-icon eye-icon--closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 10.7a2 2 0 0 0 2.7 2.7"/><path d="M9.9 5.2A11.8 11.8 0 0 1 12 5c7 0 11 7 11 7a19.2 19.2 0 0 1-3.1 3.8"/><path d="M6.1 6.1C3.1 8.1 1 12 1 12s4 7 11 7c1 0 2-.1 2.9-.4"/></svg>
                                        <svg class="eye-icon eye-icon--open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                </div>
                                <div class="d-flex align-items-center gap-2 mt-2">
                                    <div class="strength-bar"><span id="strengthFill"></span></div>
                                    <span class="small text-secondary" id="strengthLabel">Weak</span>
                                </div>
                                <div class="form-text small">At least 8 characters, with an upper case letter, a lower case letter and a number.</div>
                            </div>
                            <div>
                                <label for="password_confirmation" class="form-label small fw-semibold">Confirm password <span class="text-danger">*</span></label>
                                <div class="input-icon-group">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                                    <input id="password_confirmation" type="password" class="form-control" name="password_confirmation" placeholder="Re-enter your password" required autocomplete="new-password">
                                    <button type="button" class="toggle-password" aria-label="Show password" aria-pressed="false">
                                        <svg class="eye-icon eye-icon--closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 10.7a2 2 0 0 0 2.7 2.7"/><path d="M9.9 5.2A11.8 11.8 0 0 1 12 5c7 0 11 7 11 7a19.2 19.2 0 0 1-3.1 3.8"/><path d="M6.1 6.1C3.1 8.1 1 12 1 12s4 7 11 7c1 0 2-.1 2.9-.4"/></svg>
                                        <svg class="eye-icon eye-icon--open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <p id="pwMismatch" class="small text-danger d-none mb-2">Passwords do not match.</p>

                        <div class="wz-callout wz-callout-blue">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3 4 6v6c0 4.5 3.4 8 8 9 4.6-1 8-4.5 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                            <span><strong>Your information stays protected.</strong> Passwords are encrypted and organization documents are only visible to BloodLink verification staff.</span>
                        </div>

                        <div class="wz-nav">
                            <button type="button" class="btn btn-outline-secondary fw-bold px-4 py-2 rounded-3" data-back="2">&larr; Back</button>
                            <button type="button" class="btn btn-brand fw-bold px-4 py-2 rounded-3 ms-auto" data-next="4">Next: Review &amp; Submit &rarr;</button>
                        </div>
                    </div>

                    <!-- STEP 4: REVIEW & SUBMIT -->
                    <div class="wz-step d-none" data-step="4">
                        <div class="wz-review-grid">
                            <section class="wz-review-card" aria-labelledby="reviewProfileHeading">
                                <div class="wz-review-head"><h6 id="reviewProfileHeading">Organization Profile</h6><button type="button" class="wz-edit" data-goto="1">Edit</button></div>
                                <div class="wz-review-row"><span class="k">Name</span><span class="v" data-review="name">—</span></div>
                                <div class="wz-review-row"><span class="k">Type</span><span class="v" data-review="type">—</span></div>
                                <div class="wz-review-row"><span class="k">Contact</span><span class="v" data-review="phone">—</span></div>
                                <div class="wz-review-row"><span class="k">Representative</span><span class="v" data-review="representative">—</span></div>
                            </section>

                            <section class="wz-review-card" aria-labelledby="reviewLocationHeading">
                                <div class="wz-review-head"><h6 id="reviewLocationHeading">Location &amp; Facility</h6><button type="button" class="wz-edit" data-goto="2">Edit</button></div>
                                <div class="wz-review-row"><span class="k">City</span><span class="v" data-review="city">—</span></div>
                                <div class="wz-review-row"><span class="k">Coordinates</span><span class="v" id="rvCoordinates">—</span></div>
                                <div class="wz-review-row"><span class="k">Storage</span><span class="v" id="rvStorage">—</span></div>
                                <div class="wz-review-row d-none" id="rvFacilityDetailsRow"><span class="k">Facility details</span><span class="v" id="rvFacilityDetails">—</span></div>
                                <div class="wz-review-row"><span class="k">Document</span><span class="v" data-review="verification_document">—</span></div>
                            </section>

                            <section class="wz-review-card" aria-labelledby="reviewAccountHeading">
                                <div class="wz-review-head"><h6 id="reviewAccountHeading">Account Access</h6><button type="button" class="wz-edit" data-goto="3">Edit</button></div>
                                <div class="wz-review-row"><span class="k">Account holder</span><span class="v" data-review="account_name">—</span></div>
                                <div class="wz-review-row"><span class="k">Email</span><span class="v" data-review="account_email">—</span></div>
                                <div class="wz-review-row"><span class="k">Password</span><span class="v" aria-label="Password entered">••••••••</span></div>
                            </section>
                        </div>

                        <div class="form-check mb-4">
                            <input id="terms" name="terms" value="1" type="checkbox" class="form-check-input" required>
                            <label for="terms" class="form-check-label small text-secondary">
                                I agree to the <a href="{{ route('terms') }}" target="_blank" rel="noopener" class="fw-semibold text-brand">Terms of Service</a> and <a href="{{ route('privacy') }}" target="_blank" rel="noopener" class="fw-semibold text-brand">Privacy Policy</a>.
                            </label>
                        </div>

                        <div class="wz-nav">
                            <button type="button" class="btn btn-outline-secondary fw-bold px-4 py-2 rounded-3" data-back="3">&larr; Back</button>
                            <button type="submit" class="btn btn-brand fw-bold px-4 py-2 rounded-3 ms-auto">Submit registration</button>
                        </div>
                    </div>

                </form>

                <p class="text-center small text-secondary mt-4 mb-0">
                    Already registered? <a href="{{ route('login', ['portal' => 'organization']) }}" class="fw-semibold text-brand">Sign in<span class="d-none d-sm-inline"> to your organization portal</span><span class="d-inline d-sm-none"> to your portal</span></a>
                </p>
            </div>
        </div>
    </div>



    <div class="wz-location-modal" id="locationPickerModal" aria-hidden="true" hidden>
        <div class="wz-location-modal__backdrop" data-close-location-picker></div>
        <section class="wz-location-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="locationPickerTitle" tabindex="-1">
            <header class="wz-location-modal__header">
                <div>
                    <span class="wz-location-modal__eyebrow">LOCATION PICKER</span>
                    <h2 id="locationPickerTitle">Pin your organization</h2>
                    <p>Search for an address, then fine-tune the pin on the map.</p>
                </div>
                <button type="button" class="wz-location-modal__close" data-close-location-picker aria-label="Close location picker">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                </button>
            </header>
            <div class="wz-location-modal__body">
                <div class="wz-map-search-row">
                    <label class="visually-hidden" for="placeSearch">Search for an address or place</label>
                    <div class="input-icon-group flex-grow-1">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                        <input type="search" class="form-control" id="placeSearch" placeholder="Search address or place" aria-label="Search for an address or place">
                    </div>
                    <button type="button" class="btn btn-outline-secondary fw-bold px-3 rounded-3" id="searchPlace" aria-label="Search for address"><span class="d-none d-sm-inline">Search</span><span class="d-inline d-sm-none">Go</span></button>
                </div>
                <div class="wz-map wz-map--picker" id="wzMap" tabindex="0" aria-label="Interactive map. Click to place a pin or drag the marker to adjust it." aria-describedby="pinHint"></div>
                <p class="wz-map-selection-summary" id="wzMapSelectionSummary">No pin selected yet.</p>
                <p class="wz-hint" id="pinHint" role="status" aria-live="polite">Search above or click the map to place a pin. Drag the marker to fine-tune it.</p>
            </div>
            <footer class="wz-location-modal__footer">
                <span>Your pin is saved after confirmation.</span>
                <div>
                    <button type="button" class="btn btn-outline-secondary fw-bold rounded-3" data-close-location-picker>Cancel</button>
                    <button type="button" class="btn btn-brand fw-bold rounded-3" id="useLocation" disabled>Use this location</button>
                </div>
            </footer>
        </section>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin="anonymous"></script>

    <script>
        (function () {
            const form = document.getElementById('orgForm');
            const steps = [...form.querySelectorAll('.wz-step')];
            const sideItems = [...document.querySelectorAll('.wz-side-item')];
            const chip = document.getElementById('wzStepChip');
            const title = document.getElementById('wzStepTitle');
            const sub = document.getElementById('wzStepSub');
            const bar = document.getElementById('wzProgressBar');
            const STEP_COUNT = 4;

            const META = {
                1: ['Organization Profile', 'Add your organization details and tell us whether you have blood storage.'],
                2: ['Location & Facility', 'Pin your location and add facility details.'],
                3: ['Account Setup', 'Create a secure login to manage your organization.'],
                4: ['Review & Submit', 'Please review your details before sending them for verification.'],
            };

            const latitude = document.getElementById('latitude');
            const longitude = document.getElementById('longitude');
            const pinHint = document.getElementById('pinHint');
            const mapElement = document.getElementById('wzMap');
            const locationModal = document.getElementById('locationPickerModal');
            const openLocationPickerButton = document.getElementById('openLocationPicker');
            const useLocationButton = document.getElementById('useLocation');
            const locationPickerButtonText = document.getElementById('locationPickerButtonText');
            const selectedLocationTitle = document.getElementById('selectedLocationTitle');
            const selectedLocationCoordinates = document.getElementById('selectedLocationCoordinates');
            const locationSelectionHint = document.getElementById('locationSelectionHint');
            const mapSelectionSummary = document.getElementById('wzMapSelectionSummary');
            const placeSearchInput = document.getElementById('placeSearch');
            const searchPlaceButton = document.getElementById('searchPlace');
            const password = document.getElementById('password');
            const confirmField = document.getElementById('password_confirmation');
            const pwMismatch = document.getElementById('pwMismatch');
            const DEFAULT_LOCATION = [10.3157, 123.8854]; // Cebu City fallback
            let leafletMap = null;
            let locationMarker = null;
            let pendingLocation = null;
            let committedLocationLabel = '';
            let previousFocus = null;
            let lastGeocodeAt = 0;
            let geocodeInFlight = false;

            /* ------------------------------------------------------------------
               Validation helpers
               ------------------------------------------------------------------ */
            function coordinatesAreValid() {
                const lat = Number(latitude.value);
                const lng = Number(longitude.value);
                return latitude.value.trim() !== '' && longitude.value.trim() !== '' &&
                    Number.isFinite(lat) && Number.isFinite(lng) &&
                    lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180;
            }

            const fieldsOf = n => [...steps[n - 1].querySelectorAll('input, select, textarea')];

            // Checks that go beyond native constraint validation.
            function extraProblem(n) {
                if (n === 2 && !coordinatesAreValid()) return 'pin';
                if (n === 3 && password.value !== confirmField.value) return 'mismatch';
                return null;
            }

            // Silent check (no UI). Disabled fields are skipped by checkValidity().
            function stepIsValid(n) {
                return fieldsOf(n).every(el => el.checkValidity()) && !extraProblem(n);
            }

            // First incomplete step among 1..upTo, or 0 when all of them are complete.
            function firstInvalidStep(upTo) {
                for (let n = 1; n <= upTo; n++) if (!stepIsValid(n)) return n;
                return 0;
            }

            const currentStep = () => +steps.find(s => !s.classList.contains('d-none')).dataset.step;

            // Validates a step AND shows the message. The step must be visible for the bubble to appear.
            function validateStep(n) {
                const invalid = fieldsOf(n).find(el => !el.checkValidity());
                if (invalid) {
                    if (invalid.type === 'file') invalid.closest('.rf-file').classList.add('is-invalid');
                    invalid.reportValidity();
                    invalid.focus();
                    return false;
                }
                const problem = extraProblem(n);
                if (problem === 'pin') {
                    pinHint.textContent = 'Please select a map location or enter valid coordinates before continuing.';
                    pinHint.classList.add('is-error');
                    const fallback = document.getElementById('coordinateFallback');
                    if (!fallback.classList.contains('d-none')) fallback.querySelector('input').focus();
                    else openLocationPicker();
                    return false;
                }
                if (problem === 'mismatch') {
                    pwMismatch.classList.remove('d-none');
                    confirmField.focus();
                    return false;
                }
                return true;
            }

            /* ------------------------------------------------------------------
               Step navigation (stepper is locked until earlier steps are complete)
               ------------------------------------------------------------------ */
            function updateSidebar() {
                const cur = currentStep();
                sideItems.forEach(it => {
                    const s = +it.dataset.side;
                    const locked = s > cur && firstInvalidStep(s - 1) !== 0;
                    const done = s !== cur && !locked && stepIsValid(s);
                    it.classList.toggle('is-active', s === cur);
                    it.classList.toggle('is-done', done);
                    it.classList.toggle('is-locked', locked);
                    it.setAttribute('aria-disabled', locked ? 'true' : 'false');
                    it.setAttribute('aria-current', s === cur ? 'step' : 'false');
                });
            }

            function showStep(n) {
                steps.forEach(s => s.classList.toggle('d-none', +s.dataset.step !== n));
                chip.textContent = `Step ${n} of ${STEP_COUNT}`;
                title.textContent = META[n][0];
                sub.textContent = META[n][1];
                bar.style.width = (n / STEP_COUNT * 100) + '%';
                bar.parentElement.setAttribute('aria-valuenow', String(n));
                if (n === STEP_COUNT) buildReview();
                syncLocationSummary();
                updateSidebar();
                window.scrollTo({ top: 0, behavior: 'smooth' });
                const panel = document.querySelector('.auth-form-panel--register');
                if (panel) panel.scrollTo({ top: 0, behavior: 'smooth' });
            }

            // Going back is always allowed. Going forward requires every step before the target to be complete;
            // otherwise the user is kept on (or sent back to) the first incomplete step and told what is missing.
            function requestStep(target) {
                const cur = currentStep();
                if (target <= cur) { showStep(target); return; }
                const bad = firstInvalidStep(target - 1);
                if (!bad) { showStep(target); return; }
                if (bad !== cur) showStep(bad);
                validateStep(bad);
            }

            form.querySelectorAll('[data-next]').forEach(btn => btn.addEventListener('click', () => requestStep(+btn.dataset.next)));
            form.querySelectorAll('[data-back]').forEach(btn => btn.addEventListener('click', () => showStep(+btn.dataset.back)));
            document.querySelectorAll('.wz-edit[data-goto]').forEach(btn => btn.addEventListener('click', () => showStep(+btn.dataset.goto)));

            sideItems.forEach(item => {
                item.addEventListener('click', () => requestStep(+item.dataset.goto));
                item.addEventListener('keydown', e => {
                    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); requestStep(+item.dataset.goto); }
                });
            });

            // Enter inside a text field moves to the next step instead of submitting a half-filled form
            form.addEventListener('keydown', e => {
                if (e.key !== 'Enter' || e.target.tagName === 'TEXTAREA' || e.target.type === 'submit' || e.target.type === 'button') return;
                const n = currentStep();
                if (n < STEP_COUNT) {
                    e.preventDefault();
                    form.querySelector(`.wz-step[data-step="${n}"] [data-next]`).click();
                }
            });

            // The form is novalidate (hidden steps can't show native bubbles), so check every step on submit
            // and send the user back to the first step that needs attention.
            form.addEventListener('submit', e => {
                const bad = firstInvalidStep(STEP_COUNT);
                if (bad) {
                    e.preventDefault();
                    showStep(bad);
                    validateStep(bad);
                }
            });

            // Keep the stepper's locked/done state in sync while the user types.
            form.addEventListener('input', updateSidebar);
            form.addEventListener('change', updateSidebar);

            /* ------------------------------------------------------------------
               Step 1 -> Step 2: storage facility fields
               ------------------------------------------------------------------ */
            const storageDetails = document.getElementById('storageDetails');
            const storageInputs = [...storageDetails.querySelectorAll('input')];
            function syncStorage() {
                const choice = form.querySelector('input[name="has_blood_storage"]:checked');
                const hasStorage = !!choice && choice.value === 'yes';
                storageDetails.classList.toggle('d-none', !hasStorage);
                storageInputs.forEach(field => {
                    field.required = hasStorage;
                    field.disabled = !hasStorage;
                    if (!hasStorage) field.value = '';
                });
                updateSidebar();
            }
            form.querySelectorAll('input[name="has_blood_storage"]').forEach(radio => radio.addEventListener('change', syncStorage));

            // Prefill account holder from the representative until the user edits it
            const rep = form.elements.representative;
            const accountName = form.elements.account_name;
            rep.addEventListener('input', () => { if (!accountName.dataset.edited) accountName.value = rep.value; });
            accountName.addEventListener('input', () => { accountName.dataset.edited = 'true'; });

            /* ------------------------------------------------------------------
               Verification document dropzone
               ------------------------------------------------------------------ */
            const doc = document.getElementById('verification_document');
            const docDefault = doc.closest('.rf-file').querySelector('.rf-file-name').textContent;
            const MAX_DOC_BYTES = 5 * 1024 * 1024;
            doc.addEventListener('change', () => {
                const box = doc.closest('.rf-file');
                const file = doc.files[0];
                doc.setCustomValidity(file && file.size > MAX_DOC_BYTES ? 'File is larger than 5MB. Please choose a smaller one.' : '');
                box.classList.toggle('is-invalid', !!file && !doc.checkValidity());
                box.querySelector('.rf-file-name').textContent = file ? file.name : docDefault;
                if (file && !doc.checkValidity()) doc.reportValidity();
            });

            /* ------------------------------------------------------------------
               Location preview and modal-based Leaflet pin picker
               ------------------------------------------------------------------ */
            function pointFrom(latlng) {
                const lat = Number(latlng.lat ?? latlng[0]);
                const lng = Number(latlng.lng ?? latlng[1]);
                if (!Number.isFinite(lat) || !Number.isFinite(lng) || lat < -90 || lat > 90 || lng < -180 || lng > 180) return null;
                return { lat, lng };
            }

            function formattedCoordinates(point) {
                return `${Number(point.lat).toFixed(7)}, ${Number(point.lng).toFixed(7)}`;
            }

            function syncLocationSummary() {
                if (!coordinatesAreValid()) {
                    selectedLocationTitle.textContent = 'No pin yet';
                    selectedLocationCoordinates.textContent = 'Choose a point on the map.';
                    locationSelectionHint.textContent = 'Required. Select “Use this location” in the map to save your pin.';
                    locationPickerButtonText.textContent = 'Choose pin';
                    return;
                }
                const point = { lat: Number(latitude.value), lng: Number(longitude.value) };
                selectedLocationTitle.textContent = 'Pin selected';
                selectedLocationCoordinates.textContent = committedLocationLabel || formattedCoordinates(point);
                locationSelectionHint.textContent = 'Your selected location is saved. You can change it at any time.';
                locationPickerButtonText.textContent = 'Change pin';
            }

            function syncCoordinates(latlng, label = '') {
                const point = pointFrom(latlng);
                if (!point) return false;
                latitude.value = point.lat.toFixed(7);
                longitude.value = point.lng.toFixed(7);
                const fallbackLat = document.getElementById('latitudeFallback');
                const fallbackLng = document.getElementById('longitudeFallback');
                if (fallbackLat) fallbackLat.value = latitude.value;
                if (fallbackLng) fallbackLng.value = longitude.value;
                committedLocationLabel = label;
                syncLocationSummary();
                pinHint.textContent = label ? `Location saved: ${label}` : `Location saved: ${latitude.value}, ${longitude.value}.`;
                pinHint.classList.remove('is-error');
                updateSidebar();
                return true;
            }

            function renderMarker(point) {
                if (!leafletMap || !window.L) return;
                const markerPoint = L.latLng(point.lat, point.lng);
                if (!locationMarker) {
                    locationMarker = L.marker(markerPoint, { draggable: true, autoPan: true }).addTo(leafletMap);
                    locationMarker.on('dragend', () => setPendingLocation(locationMarker.getLatLng(), false));
                } else {
                    locationMarker.setLatLng(markerPoint);
                }
            }

            function setPendingLocation(latlng, zoomToLocation = true, label = '') {
                const point = pointFrom(latlng);
                if (!point) return false;
                pendingLocation = { ...point, label };
                renderMarker(point);
                if (zoomToLocation && leafletMap) leafletMap.setView([point.lat, point.lng], Math.max(14, leafletMap.getZoom()));
                mapSelectionSummary.textContent = label ? `Found: ${label}` : `Selected pin: ${formattedCoordinates(point)}`;
                useLocationButton.disabled = false;
                pinHint.textContent = label
                    ? 'Place found. Select “Use this location” to save the pin, or drag the marker to refine it.'
                    : 'Pin ready. Select “Use this location” to save it, or drag the marker to refine it.';
                pinHint.classList.remove('is-error');
                return true;
            }

            function restorePin() {
                if (!coordinatesAreValid()) {
                    pendingLocation = null;
                    useLocationButton.disabled = true;
                    mapSelectionSummary.textContent = 'No pin selected yet.';
                    if (locationMarker && leafletMap) {
                        leafletMap.removeLayer(locationMarker);
                        locationMarker = null;
                    }
                    return;
                }
                const point = { lat: Number(latitude.value), lng: Number(longitude.value), label: committedLocationLabel };
                pendingLocation = point;
                renderMarker(point);
                if (leafletMap) leafletMap.setView([point.lat, point.lng], Math.max(14, leafletMap.getZoom()));
                mapSelectionSummary.textContent = committedLocationLabel || `Current saved pin: ${formattedCoordinates(point)}`;
                useLocationButton.disabled = false;
                pinHint.textContent = 'Your saved pin is shown. Drag it to adjust, then select “Use this location”.';
                pinHint.classList.remove('is-error');
            }

            function initializeMap() {
                if (leafletMap) return true;
                if (!window.L || typeof window.L.map !== 'function' || typeof window.L.tileLayer !== 'function') {
                    mapElement.classList.add('wz-map--unavailable');
                    document.getElementById('coordinateFallback').classList.remove('d-none');
                    pinHint.textContent = 'The interactive map did not load. You can search above or enter coordinates after closing this window.';
                    return false;
                }
                leafletMap = L.map(mapElement, { scrollWheelZoom: false }).setView(DEFAULT_LOCATION, 13);
                const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap contributors</a>'
                }).addTo(leafletMap);
                tiles.on('tileerror', () => {
                    pinHint.textContent = 'Map tiles could not be loaded. You can still search, place a pin, or enter coordinates manually.';
                    document.getElementById('coordinateFallback').classList.remove('d-none');
                });
                leafletMap.on('click', event => setPendingLocation(event.latlng));
                return true;
            }

            function openLocationPicker() {
                if (!locationModal.hidden) return;
                previousFocus = document.activeElement;
                locationModal.hidden = false;
                locationModal.setAttribute('aria-hidden', 'false');
                document.body.classList.add('wz-location-modal-open');
                openLocationPickerButton.setAttribute('aria-expanded', 'true');
                if (coordinatesAreValid()) restorePin();
                else {
                    pendingLocation = null;
                    useLocationButton.disabled = true;
                    mapSelectionSummary.textContent = 'No pin selected yet.';
                    pinHint.classList.remove('is-error');
                    pinHint.textContent = 'Search above or click the map to place a pin. Drag the marker to fine-tune it.';
                }
                const ready = initializeMap();
                if (ready) {
                    window.requestAnimationFrame(() => {
                        leafletMap.invalidateSize({ pan: false });
                        restorePin();
                    });
                }
                window.setTimeout(() => placeSearchInput.focus(), 60);
            }

            function commitPendingLocation() {
                if (!pendingLocation) return false;
                return syncCoordinates(pendingLocation, pendingLocation.label || '');
            }

            function closeLocationPicker(commitSelection = false) {
                if (commitSelection && !commitPendingLocation()) return;
                if (!commitSelection) restorePin();
                locationModal.hidden = true;
                locationModal.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('wz-location-modal-open');
                openLocationPickerButton.setAttribute('aria-expanded', 'false');
                const focusTarget = previousFocus && document.contains(previousFocus) ? previousFocus : openLocationPickerButton;
                if (focusTarget && typeof focusTarget.focus === 'function') focusTarget.focus();
            }

            async function searchPlace() {
                if (geocodeInFlight) return;
                const query = placeSearchInput.value.trim();
                if (!query) {
                    pinHint.textContent = 'Enter an address or place name to search.';
                    pinHint.classList.add('is-error');
                    placeSearchInput.focus();
                    return;
                }
                geocodeInFlight = true;
                searchPlaceButton.disabled = true;
                searchPlaceButton.setAttribute('aria-busy', 'true');
                const originalLabel = searchPlaceButton.getAttribute('aria-label');
                searchPlaceButton.setAttribute('aria-label', 'Searching for address');
                const waitMs = 1100 - (Date.now() - lastGeocodeAt);
                if (waitMs > 0) await new Promise(resolve => window.setTimeout(resolve, waitMs));
                lastGeocodeAt = Date.now();
                pinHint.textContent = 'Searching OpenStreetMap for that address…';
                pinHint.classList.remove('is-error');
                try {
                    const url = new URL('https://nominatim.openstreetmap.org/search');
                    url.search = new URLSearchParams({ format: 'jsonv2', limit: '1', q: query });
                    const response = await fetch(url, { headers: { Accept: 'application/json' } });
                    if (!response.ok) throw new Error('The map search service is unavailable right now.');
                    const results = await response.json();
                    if (!results.length) {
                        pinHint.textContent = 'No matching place found. Try adding the city or country.';
                        pinHint.classList.add('is-error');
                        return;
                    }
                    const result = results[0];
                    const point = pointFrom({ lat: Number(result.lat), lng: Number(result.lon) });
                    if (!point) throw new Error('The search returned invalid coordinates. Try a more specific address.');
                    setPendingLocation(point, true, result.display_name);
                    if (leafletMap) {
                        const leafletPoint = L.latLng(point.lat, point.lng);
                        leafletMap.openPopup(L.popup().setLatLng(leafletPoint).setContent(document.createTextNode(result.display_name)));
                    }
                } catch (error) {
                    pinHint.textContent = error.message || 'Could not search for that place. Try again or place a pin manually.';
                    pinHint.classList.add('is-error');
                } finally {
                    searchPlaceButton.disabled = false;
                    searchPlaceButton.removeAttribute('aria-busy');
                    searchPlaceButton.setAttribute('aria-label', originalLabel || 'Search for address');
                    geocodeInFlight = false;
                }
            }

            ['latitudeFallback', 'longitudeFallback'].forEach(id => {
                document.getElementById(id).addEventListener('input', () => {
                    latitude.value = document.getElementById('latitudeFallback').value.trim();
                    longitude.value = document.getElementById('longitudeFallback').value.trim();
                    if (coordinatesAreValid()) {
                        committedLocationLabel = '';
                        pinHint.textContent = `Coordinates saved: ${latitude.value}, ${longitude.value}.`;
                        pinHint.classList.remove('is-error');
                        renderMarker({ lat: Number(latitude.value), lng: Number(longitude.value) });
                    }
                    syncLocationSummary();
                    updateSidebar();
                });
            });

            openLocationPickerButton.addEventListener('click', openLocationPicker);
            useLocationButton.addEventListener('click', () => closeLocationPicker(true));
            locationModal.addEventListener('click', event => {
                if (event.target.closest('[data-close-location-picker]')) closeLocationPicker(false);
            });
            locationModal.addEventListener('keydown', event => {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    closeLocationPicker(false);
                    return;
                }
                if (event.key !== 'Tab') return;
                const focusable = [...locationModal.querySelectorAll('button:not(:disabled), input:not(:disabled), [tabindex="0"]')]
                    .filter(el => el.offsetParent !== null);
                if (!focusable.length) return;
                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
                else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
            });
            searchPlaceButton.addEventListener('click', searchPlace);
            placeSearchInput.addEventListener('keydown', event => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    event.stopPropagation();
                    searchPlace();
                }
            });

            /* ------------------------------------------------------------------
               Password: show/hide, match check, strength meter
               ------------------------------------------------------------------ */
            document.querySelectorAll('.toggle-password').forEach(toggleBtn => {
                toggleBtn.addEventListener('click', () => {
                    const input = toggleBtn.closest('.input-icon-group').querySelector('input');
                    const show = input.type === 'password';
                    input.type = show ? 'text' : 'password';
                    toggleBtn.classList.toggle('is-visible', show);
                    toggleBtn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                    toggleBtn.setAttribute('aria-pressed', show ? 'true' : 'false');
                });
            });

            const syncMismatch = () => pwMismatch.classList.toggle('d-none', !confirmField.value || password.value === confirmField.value);
            password.addEventListener('input', syncMismatch);
            confirmField.addEventListener('input', syncMismatch);

            const strengthFill = document.getElementById('strengthFill');
            const strengthLabel = document.getElementById('strengthLabel');
            password.addEventListener('input', () => {
                const val = password.value;
                let score = 0;
                if (val.length >= 8) score++;
                if (/[A-Z]/.test(val)) score++;
                if (/[0-9]/.test(val)) score++;
                if (/[^A-Za-z0-9]/.test(val)) score++;
                const levels = [
                    { width: '0%',   color: '#e9dcd2', label: 'Weak' },
                    { width: '30%',  color: '#d99a3a', label: 'Weak' },
                    { width: '55%',  color: '#d99a3a', label: 'Fair' },
                    { width: '80%',  color: '#4d9a5f', label: 'Good' },
                    { width: '100%', color: '#2f7a42', label: 'Strong' }
                ];
                const level = levels[val.length === 0 ? 0 : Math.max(score, 1)];
                strengthFill.style.width = level.width;
                strengthFill.style.background = level.color;
                strengthLabel.textContent = val.length === 0 ? '' : level.label;
            });

            /* ------------------------------------------------------------------
               Review step
               ------------------------------------------------------------------ */
            function buildReview() {
                document.querySelectorAll('[data-review]').forEach(target => {
                    const field = form.elements[target.dataset.review];
                    if (!field) return;
                    let val;
                    if (field.type === 'file') val = field.files[0] ? field.files[0].name : 'Not attached';
                    else if (field.tagName === 'SELECT') val = field.value && field.selectedOptions[0] ? field.selectedOptions[0].text : '';
                    else val = field.value;
                    target.textContent = (val && String(val).trim()) || '—';
                });
                document.getElementById('rvCoordinates').textContent = coordinatesAreValid() ? `${latitude.value}, ${longitude.value}` : 'Not pinned';
                const storage = form.querySelector('input[name="has_blood_storage"]:checked');
                const hasStorage = !!storage && storage.value === 'yes';
                document.getElementById('rvStorage').textContent = storage ? (hasStorage ? 'Own facility' : 'No own facility') : '—';
                const facilityDetails = ['facility_name', 'facility_type', 'facility_address']
                    .map(name => form.elements[name].value.trim())
                    .filter(Boolean)
                    .join(' · ');
                document.getElementById('rvFacilityDetails').textContent = facilityDetails || '—';
                document.getElementById('rvFacilityDetailsRow').classList.toggle('d-none', !hasStorage);
            }

            /* ------------------------------------------------------------------
               Initial state (reopen on the step with a server-side error)
               ------------------------------------------------------------------ */
            syncStorage();
            syncMismatch();
            const serverErrors = @json($errors->keys());
            if (serverErrors.length) {
                const stepOf = key => {
                    const field = form.elements[key];
                    const el = field && (field instanceof Element ? field : field[0]);
                    const holder = el && el.closest ? el.closest('.wz-step') : null;
                    return holder ? +holder.dataset.step : 1;
                };
                showStep(Math.min(...serverErrors.map(stepOf)));
            } else {
                showStep(1);
            }
        })();
    </script>
</x-guest-layout>