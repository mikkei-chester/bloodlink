@php($activePortal = old('portal', 'donor'))
<x-guest-layout>
    <link rel="stylesheet" href="{{ asset('css/landingPage.css') }}">
    <style>
        /* Keep the card a constant height so switching portals never shifts it */
        .auth-card {
            min-height: 660px;
            display: flex;
            flex-direction: column;
        }
        /* Longest subtitle wraps without pushing the form down */
        #authFormSubtitle { min-height: 1.5em; }
        @media (max-width: 576px) {
            .auth-card { min-height: 620px; }
        }
    </style>
    <div class="auth-shell">

        <!-- LEFT BRAND PANEL -->
        <aside class="auth-brand auth-brand--redesign col-lg-5 d-none d-lg-flex" aria-labelledby="authBrandHeadline">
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

            <div class="auth-brand__content">
                <span class="auth-brand__eyebrow"><span class="auth-brand__live-dot"></span> The network is stronger together</span>
                <h1 id="authBrandHeadline">Welcome back, hero.</h1>
                <p id="authBrandSubtext">Sign in to track your donations, manage appointments, and see the difference you're making across your community.</p>

                <div class="auth-brand__quote">
                    <span class="auth-brand__quote-mark">“</span>
                    <p id="authBrandQuote">One donation can save up to three lives. Every appointment you keep matters.</p>
                    <span class="auth-brand__quote-rule"></span>
                </div>
            </div>

            <div class="auth-brand__footer"><span>BloodLink community</span><span class="auth-brand__footer-line"></span><span>&copy; {{ date('Y') }}</span></div>
        </aside>

        <!-- RIGHT FORM PANEL -->
        <div class="auth-form-panel col-lg-7 col-12">
            <div class="auth-card">

                <!-- mobile-only brand mark -->
                <a href="{{ url('/') }}" class="d-lg-none d-flex align-items-center gap-2 fw-bold text-decoration-none mb-4 justify-content-center">
                    <svg width="30" height="30" viewBox="0 0 34 34" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M17 3C9 3 3 8.8 3 16.2c0 8.4 8 12.6 14 14.6 6-2 14-6.2 14-14.6C31 8.8 25 3 17 3Z" fill="#7a231d"/>
                        <circle cx="17" cy="14.5" r="3.4" fill="#fff"/>
                        <path d="M17 18.2c-3.4 0-6.2 2-6.2 5.6h12.4c0-3.6-2.8-5.6-6.2-5.6Z" fill="#fff"/>
                    </svg>
                    <span class="text-brand">{{ strtoupper(config('app.name', 'BloodLink')) }}</span>
                </a>

                <!-- Portal switcher -->
                <div class="auth-tabs" role="tablist" aria-label="Choose login type">
                    <button type="button" class="auth-tab {{ $activePortal === 'donor' ? 'active' : '' }}" role="tab" aria-selected="{{ $activePortal === 'donor' ? 'true' : 'false' }}" data-portal="donor"
                        data-form-title="Log in to your account"
                        data-form-subtitle="Enter your details to continue saving lives."
                        data-brand-headline="Welcome back, hero."
                        data-brand-subtext="Sign in to track your donations, manage appointments, and see the difference you're making across your community."
                        data-brand-quote="One donation can save up to three lives. Every appointment you keep matters.">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 2s7 7.5 7 12a7 7 0 1 1-14 0c0-4.5 7-12 7-12Z"/></svg>
                        <span>Donor / Requester</span>
                    </button>
                    <button type="button" class="auth-tab {{ $activePortal === 'organization' ? 'active' : '' }}" role="tab" aria-selected="{{ $activePortal === 'organization' ? 'true' : 'false' }}" data-portal="organization"
                        data-form-title="Organization Login"
                        data-form-subtitle="Sign in to manage your facility's blood bank."
                        data-brand-headline="Welcome back, partner."
                        data-brand-subtext="Sign in to manage blood requests, monitor your stock, and coordinate with donors in your area."
                        data-brand-quote="Every facility connected means faster help for the patients who need it most.">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 21V7l8-4 8 4v14"/><path d="M9 21v-6h6v6"/><path d="M9 10h6M12 7v6"/></svg>
                        <span>Organization</span>
                    </button>
                    <button type="button" class="auth-tab {{ $activePortal === 'admin' ? 'active' : '' }}" role="tab" aria-selected="{{ $activePortal === 'admin' ? 'true' : 'false' }}" data-portal="admin"
                        data-form-title="Admin Login"
                        data-form-subtitle="Restricted access for system administrators."
                        data-brand-headline="Welcome back, admin."
                        data-brand-subtext="Sign in to oversee the platform, manage accounts, and keep the network running smoothly."
                        data-brand-quote="Behind every successful match is a system working quietly to connect the right people.">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 2 4 5v6c0 5 3.4 8.7 8 11 4.6-2.3 8-6 8-11V5l-8-3Z"/><rect x="9.5" y="11" width="5" height="4" rx="1"/><path d="M12 11V9.5"/></svg>
                        <span>Admin</span>
                    </button>
                </div>

                <h2 class="fw-bold mb-1" id="authFormTitle">Log in to your account</h2>
                <p class="text-secondary mb-4" id="authFormSubtitle">Enter your details to continue saving lives.</p>

                <!-- Session Status -->
                <x-auth-session-status class="mb-4" :status="session('status')" />

                {{-- ================================================================
                     Each portal has its OWN form: own email, password, button, footer.
                     Each posts to its own route — define them in routes/auth.php:
                         Route::post('organization/login', ...)->name('organization.login');
                         Route::post('admin/login', ...)->name('admin.login');
                     Until those routes exist, the fallback keeps posting to 'login'.
                     The hidden `portal` field preserves your single-login()
                     branch logic on the backend.
                     ================================================================ --}}

                <!-- ================= DONOR / REQUESTER FORM ================= -->
                <form method="POST" action="{{ route('login') }}" data-portal-form="donor" @if($activePortal !== 'donor') style="display:none;" @endif>
                    @csrf
                    <input type="hidden" name="portal" value="donor">

                    <!-- Email Address -->
                    <div class="mb-3">
                        <label for="donor-email" class="form-label small fw-semibold">{{ __('Email address') }}</label>
                        <div class="input-icon-group">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                            <input id="donor-email"
                                   type="email"
                                   class="form-control"
                                   name="email"
                                   value="{{ $activePortal === 'donor' ? old('email') : '' }}"
                                   placeholder="you@example.com"
                                   required autofocus autocomplete="username">
                        </div>
                        @if($activePortal === 'donor')
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        @endif
                    </div>

                    <!-- Password -->
                    <div class="mb-2">
                        <label for="donor-password" class="form-label small fw-semibold">{{ __('Password') }}</label>
                        <div class="input-icon-group position-relative">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                            <input id="donor-password"
                                   type="password"
                                   class="form-control"
                                   name="password"
                                   placeholder="Enter your password"
                                   required autocomplete="current-password"
                                   style="padding-right:2.6rem;">
                            <button type="button" class="toggle-password" aria-label="Show password" aria-pressed="false">
                                <svg class="eye-icon eye-icon--closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 10.7a2 2 0 0 0 2.7 2.7"/><path d="M9.9 5.2A11.8 11.8 0 0 1 12 5c7 0 11 7 11 7a19.2 19.2 0 0 1-3.1 3.8"/><path d="M6.1 6.1C3.1 8.1 1 12 1 12s4 7 11 7c1 0 2-.1 2.9-.4"/></svg>
                                <svg class="eye-icon eye-icon--open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                        @if($activePortal === 'donor')
                            <x-input-error :messages="$errors->get('password')" class="mt-2" />
                        @endif
                    </div>

                    <!-- Remember Me / Forgot Password -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check">
                            <input id="donor-remember" type="checkbox" class="form-check-input" name="remember">
                            <label for="donor-remember" class="form-check-label small text-secondary">
                                {{ __('Remember me') }}
                            </label>
                        </div>

                        @if (Route::has('password.request'))
                            <a class="small fw-semibold text-brand" href="{{ route('password.request') }}">
                                {{ __('Forgot your password?') }}
                            </a>
                        @endif
                    </div>

                    <button type="submit" class="btn btn-brand fw-bold w-100 py-2 rounded-3 mb-3">
                        {{ __('Log In') }}
                    </button>

                    <div class="divider mb-3">or continue with</div>

                    <div class="row g-2 mb-4">
                        <div class="col-6">
                            <button type="button" class="social-btn">
                                <svg width="16" height="16" viewBox="0 0 24 24"><path fill="#EA4335" d="M12 10.2v3.9h5.5c-.24 1.3-1.7 3.9-5.5 3.9-3.3 0-6-2.7-6-6.1s2.7-6.1 6-6.1c1.9 0 3.2.8 3.9 1.5l2.7-2.6C16.9 3 14.7 2 12 2 6.9 2 2.7 6.1 2.7 11.2S6.9 20.4 12 20.4c6.9 0 9.1-4.8 9.1-7.3 0-.5-.1-.9-.1-1.3H12z"/></svg>
                                Google
                            </button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="social-btn">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="#1877F2"><path d="M22 12a10 10 0 1 0-11.6 9.9v-7H7.9V12h2.5V9.8c0-2.5 1.5-3.9 3.8-3.9 1.1 0 2.2.2 2.2.2v2.4h-1.2c-1.2 0-1.6.8-1.6 1.6V12h2.8l-.4 2.9h-2.4v7A10 10 0 0 0 22 12z"/></svg>
                                Facebook
                            </button>
                        </div>
                    </div>

                    <p class="text-center small text-secondary mb-0">
                        Don't have an account?
                        <a href="{{ route('register') }}" class="fw-semibold text-brand">Sign up</a>
                    </p>
                </form>

                <!-- ================= ORGANIZATION FORM ================= -->
                <form method="POST" action="{{ Route::has('organization.login') ? route('organization.login') : route('login') }}" data-portal-form="organization" @if($activePortal !== 'organization') style="display:none;" @endif>
                    @csrf
                    <input type="hidden" name="portal" value="organization">

                    <!-- Email Address -->
                    <div class="mb-3">
                        <label for="org-email" class="form-label small fw-semibold">Organization email</label>
                        <div class="input-icon-group">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                            <input id="org-email"
                                   type="email"
                                   class="form-control"
                                   name="email"
                                   value="{{ $activePortal === 'organization' ? old('email') : '' }}"
                                   placeholder="org@example.com"
                                   required autocomplete="username">
                        </div>
                        @if($activePortal === 'organization')
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        @endif
                    </div>

                    <!-- Password -->
                    <div class="mb-2">
                        <label for="org-password" class="form-label small fw-semibold">{{ __('Password') }}</label>
                        <div class="input-icon-group position-relative">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                            <input id="org-password"
                                   type="password"
                                   class="form-control"
                                   name="password"
                                   placeholder="Enter your password"
                                   required autocomplete="current-password"
                                   style="padding-right:2.6rem;">
                            <button type="button" class="toggle-password" aria-label="Show password" aria-pressed="false">
                                <svg class="eye-icon eye-icon--closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 10.7a2 2 0 0 0 2.7 2.7"/><path d="M9.9 5.2A11.8 11.8 0 0 1 12 5c7 0 11 7 11 7a19.2 19.2 0 0 1-3.1 3.8"/><path d="M6.1 6.1C3.1 8.1 1 12 1 12s4 7 11 7c1 0 2-.1 2.9-.4"/></svg>
                                <svg class="eye-icon eye-icon--open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                        @if($activePortal === 'organization')
                            <x-input-error :messages="$errors->get('password')" class="mt-2" />
                        @endif
                    </div>

                    <!-- Remember Me -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check">
                            <input id="org-remember" type="checkbox" class="form-check-input" name="remember">
                            <label for="org-remember" class="form-check-label small text-secondary">
                                {{ __('Remember me') }}
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-brand fw-bold w-100 py-2 rounded-3 mb-3">
                        Sign In to Dashboard
                    </button>

                    <div class="auth-note mb-3">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 21V7l8-4 8 4v14"/><path d="M9 21v-6h6v6"/><path d="M9 10h6M12 7v6"/></svg>
                        <span>Sign in with the credentials issued when your hospital, clinic, or blood bank was registered on {{ config('app.name', 'BloodLink') }}.</span>
                    </div>
                    <p class="text-center small text-secondary mb-0">
                        Want to list your facility?
                        <a href="{{ Route::has('auth.registerOrganization') ? route('auth.registerOrganization') : '#' }}" class="fw-semibold text-brand">Register your organization</a>
                    </p>
                </form>

                <!-- ================= ADMIN FORM ================= -->
                <form method="POST" action="{{ Route::has('admin.login') ? route('admin.login') : route('login') }}" data-portal-form="admin" @if($activePortal !== 'admin') style="display:none;" @endif>
                    @csrf
                    <input type="hidden" name="portal" value="admin">

                    <!-- Email Address -->
                    <div class="mb-3">
                        <label for="admin-email" class="form-label small fw-semibold">Admin email</label>
                        <div class="input-icon-group">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                            <input id="admin-email"
                                   type="email"
                                   class="form-control"
                                   name="email"
                                   value="{{ $activePortal === 'admin' ? old('email') : '' }}"
                                   placeholder="admin@example.com"
                                   required autocomplete="username">
                        </div>
                        @if($activePortal === 'admin')
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        @endif
                    </div>

                    <!-- Password -->
                    <div class="mb-2">
                        <label for="admin-password" class="form-label small fw-semibold">{{ __('Password') }}</label>
                        <div class="input-icon-group position-relative">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                            <input id="admin-password"
                                   type="password"
                                   class="form-control"
                                   name="password"
                                   placeholder="Enter your password"
                                   required autocomplete="current-password"
                                   style="padding-right:2.6rem;">
                            <button type="button" class="toggle-password" aria-label="Show password" aria-pressed="false">
                                <svg class="eye-icon eye-icon--closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 10.7a2 2 0 0 0 2.7 2.7"/><path d="M9.9 5.2A11.8 11.8 0 0 1 12 5c7 0 11 7 11 7a19.2 19.2 0 0 1-3.1 3.8"/><path d="M6.1 6.1C3.1 8.1 1 12 1 12s4 7 11 7c1 0 2-.1 2.9-.4"/></svg>
                                <svg class="eye-icon eye-icon--open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                        @if($activePortal === 'admin')
                            <x-input-error :messages="$errors->get('password')" class="mt-2" />
                        @endif
                    </div>

                    <!-- Remember Me -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check">
                            <input id="admin-remember" type="checkbox" class="form-check-input" name="remember">
                            <label for="admin-remember" class="form-check-label small text-secondary">
                                {{ __('Remember me') }}
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-brand fw-bold w-100 py-2 rounded-3 mb-3">
                        Admin Sign In
                    </button>

                    <div class="auth-note mb-0">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 2 4 5v6c0 5 3.4 8.7 8 11 4.6-2.3 8-6 8-11V5l-8-3Z"/><rect x="9.5" y="11" width="5" height="4" rx="1"/><path d="M12 11V9.5"/></svg>
                        <span>Admin access is granted by an existing system administrator. Contact your team if you need an account.</span>
                    </div>
                </form>

            </div>
        </div>

    </div>

    <script>
        // Show/hide password — pure UI, works for every form's toggle button
        document.querySelectorAll('.toggle-password').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = btn.parentElement.querySelector('input');
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.classList.toggle('is-visible', show);
                btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            });
        });

        // Portal switcher — donor/requester, organization, admin
        (function () {
            const tabs = document.querySelectorAll('.auth-tab');
            const forms = document.querySelectorAll('[data-portal-form]');
            const formTitle = document.getElementById('authFormTitle');
            const formSubtitle = document.getElementById('authFormSubtitle');
            const brandHeadline = document.getElementById('authBrandHeadline');
            const brandSubtext = document.getElementById('authBrandSubtext');
            const brandQuote = document.getElementById('authBrandQuote');

            function selectPortal(tab) {
                tabs.forEach((t) => {
                    const active = t === tab;
                    t.classList.toggle('active', active);
                    t.setAttribute('aria-selected', active ? 'true' : 'false');
                });

                const portal = tab.dataset.portal;

                // show only the matching form — each has its own email, password, button
                forms.forEach((f) => {
                    f.style.display = f.dataset.portalForm === portal ? '' : 'none';
                });

                formTitle.textContent = tab.dataset.formTitle;
                formSubtitle.textContent = tab.dataset.formSubtitle;

                if (brandHeadline) brandHeadline.textContent = tab.dataset.brandHeadline;
                if (brandSubtext) brandSubtext.textContent = tab.dataset.brandSubtext;
                if (brandQuote) brandQuote.textContent = tab.dataset.brandQuote;
            }

            tabs.forEach((tab) => tab.addEventListener('click', () => selectPortal(tab)));

            // Pre-select the right tab: after a failed login (old input)
            // or when arriving via ?portal=organization etc. (e.g. from
            // the organization registration page's "Sign in" link)
            const params = new URLSearchParams(window.location.search);
            const requested = @json(old('portal')) || params.get('portal');
            if (requested) {
                const target = document.querySelector(`.auth-tab[data-portal="${requested}"]`);
                if (target) selectPortal(target);
            }
        })();
    </script>

</x-guest-layout>