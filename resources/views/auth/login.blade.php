@php
    $activePortal = old('portal', request('portal', 'donor'));
    if (! in_array($activePortal, ['donor', 'organization', 'admin'], true)) {
        $activePortal = 'donor';
    }

    // Everything that differs between portals. The script swaps these in when the portal changes.
    $portals = [
        'donor' => [
            'title' => 'Log in to your account',
            'subtitle' => 'Enter your details to continue saving lives.',
            'emailLabel' => 'Email address',
            'placeholder' => 'you@example.com',
            'headline' => 'Welcome back, hero.',
            'subtext' => 'Sign in to track your donations, manage appointments, and see the difference you\'re making across your community.',
        ],
        'organization' => [
            'title' => 'Organization login',
            'subtitle' => 'Sign in to manage your facility\'s blood bank.',
            'emailLabel' => 'Work email',
            'placeholder' => 'name@hospital.ph',
            'headline' => 'Welcome back, partner.',
            'subtext' => 'Sign in to manage blood requests, monitor your stock, and coordinate with donors in your area.',
        ],
        'admin' => [
            'title' => 'Administrator login',
            'subtitle' => 'Restricted access for system administrators.',
            'emailLabel' => 'Admin email',
            'placeholder' => 'admin@example.com',
            'headline' => 'Welcome back, admin.',
            'subtext' => 'Sign in to oversee the platform, manage accounts, and keep the network running smoothly.',
        ],
    ];
    $current = $portals[$activePortal];
@endphp
<x-guest-layout>
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/landingPage.css') }}">
    @endpush

    <div class="auth-shell">

        <!-- LEFT BRAND PANEL (large screens only) -->
        <aside class="auth-brand auth-brand--redesign col-lg-5 d-none d-lg-flex" aria-labelledby="authBrandHeadline">
            <div class="auth-brand__media" aria-hidden="true">
                <picture>
                    <source srcset="{{ asset('imgs/hero-img.webp') }}" type="image/webp">
                    <img src="{{ asset('imgs/hero-img.png') }}" alt="" width="860" height="645" decoding="async" fetchpriority="high">
                </picture>
            </div>

            <a href="{{ url('/') }}" class="auth-brand__logo text-white text-decoration-none">
                <span class="auth-brand__logo-mark" aria-hidden="true">
                    <x-brand-mark size="32" style="color:#fff;" />
                </span>
                <span>BLOODLINK</span>
            </a>

            <div class="auth-brand__content" data-brand-copy>
                <h1 id="authBrandHeadline">{{ $current['headline'] }}</h1>
                <p id="authBrandSubtext">{{ $current['subtext'] }}</p>
            </div>

            <div class="auth-brand__footer"><span>BloodLink community</span><span class="auth-brand__footer-line"></span><span>&copy; {{ date('Y') }}</span></div>
        </aside>

        <!-- RIGHT FORM PANEL -->
        <div class="auth-form-panel col-lg-7 col-12">
            <div class="auth-card auth-login" data-portal="{{ $activePortal }}">

                @include('auth.partials.app-back')
                <!-- mobile-only brand mark -->
                <a href="{{ url('/') }}" class="d-lg-none d-flex align-items-center gap-2 fw-bold text-decoration-none mb-4 justify-content-center">
                    <x-brand-mark size="30" style="color:#7A231D;" />
                    <span class="text-brand">{{ strtoupper(config('app.name', 'BloodLink')) }}</span>
                </a>

                <!-- Portal switcher: members and organizations. Administrators use the link under the form. -->
                <div class="auth-tabs" role="tablist" aria-label="Choose how you sign in">
                    <span class="auth-tabs__pill" aria-hidden="true"></span>
                    <button type="button" class="auth-tab" role="tab" id="tab-donor" data-portal="donor" aria-controls="loginForm"
                            aria-selected="{{ $activePortal === 'donor' ? 'true' : 'false' }}" tabindex="{{ $activePortal === 'organization' ? '-1' : '0' }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 2s7 7.5 7 12a7 7 0 1 1-14 0c0-4.5 7-12 7-12Z"/></svg>
                        <span>Donor / Requester</span>
                    </button>
                    <button type="button" class="auth-tab" role="tab" id="tab-organization" data-portal="organization" aria-controls="loginForm"
                            aria-selected="{{ $activePortal === 'organization' ? 'true' : 'false' }}" tabindex="{{ $activePortal === 'organization' ? '0' : '-1' }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 21V7l8-4 8 4v14"/><path d="M9 21v-6h6v6"/><path d="M9 10h6M12 7v6"/></svg>
                        <span>Organization</span>
                    </button>
                </div>

                <h2 class="fw-bold mb-1" id="authFormTitle">{{ $current['title'] }}</h2>
                <p class="auth-subtitle mb-4" id="authFormSubtitle">{{ $current['subtitle'] }}</p>

                <x-auth-session-status class="mb-4" :status="session('status')" />

                {{-- One form for every portal: the `portal` field tells AuthenticatedSessionController::store where to send the user. --}}
                <form method="POST" action="{{ route('login') }}" id="loginForm" role="tabpanel" aria-labelledby="authFormTitle" novalidate>
                    @csrf
                    <input type="hidden" name="portal" id="loginPortal" value="{{ $activePortal }}">

                    <div class="auth-field mb-3 @error('email') has-error @enderror">
                        <label for="login-email" class="form-label" id="emailLabel">{{ $current['emailLabel'] }}</label>
                        <div class="input-icon-group">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                            <input id="login-email" type="email" name="email" value="{{ old('email') }}"
                                   class="form-control @error('email') is-invalid @enderror"
                                   placeholder="{{ $current['placeholder'] }}"
                                   required autofocus autocomplete="username" inputmode="email"
                                   @error('email') aria-invalid="true" aria-describedby="login-email-error" @enderror>
                        </div>
                        <x-input-error :messages="$errors->get('email')" class="mt-2" id="login-email-error" role="alert" />
                    </div>

                    <div class="auth-field mb-2 @error('password') has-error @enderror">
                        <label for="login-password" class="form-label">{{ __('Password') }}</label>
                        <div class="input-icon-group position-relative">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                            <input id="login-password" type="password" name="password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   placeholder="Enter your password"
                                   required autocomplete="current-password"
                                   aria-describedby="capsHint @error('password') login-password-error @enderror"
                                   @error('password') aria-invalid="true" @enderror>
                            <button type="button" class="toggle-password" aria-label="Show password" aria-pressed="false">
                                <svg class="eye-icon eye-icon--closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 10.7a2 2 0 0 0 2.7 2.7"/><path d="M9.9 5.2A11.8 11.8 0 0 1 12 5c7 0 11 7 11 7a19.2 19.2 0 0 1-3.1 3.8"/><path d="M6.1 6.1C3.1 8.1 1 12 1 12s4 7 11 7c1 0 2-.1 2.9-.4"/></svg>
                                <svg class="eye-icon eye-icon--open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                        <p class="auth-caps" id="capsHint" aria-live="polite"></p>
                        <x-input-error :messages="$errors->get('password')" class="mt-2" id="login-password-error" role="alert" />
                    </div>

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
                        <div class="form-check mb-0">
                            <input id="login-remember" type="checkbox" class="form-check-input" name="remember" @checked(old('remember')) data-app-default="{{ count(old()) ? '0' : '1' }}">
                            <label for="login-remember" class="form-check-label">{{ __('Remember me') }}</label>
                        </div>
                        @if (Route::has('password.request'))
                            <a class="auth-link" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
                        @endif
                    </div>

                    <button type="submit" class="btn btn-brand auth-submit w-100 mb-3">
                        <span class="auth-submit__spinner" aria-hidden="true"></span>
                        <span class="auth-submit__label">Log in</span>
                    </button>

                    <p class="auth-foot" data-show-for="donor" @if($activePortal !== 'donor') hidden @endif>
                        Don't have an account? <a href="{{ route('register') }}" class="auth-link">Sign up</a>
                    </p>

                    <div data-show-for="organization" @if($activePortal !== 'organization') hidden @endif>
                        <div class="auth-note mb-3">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 21V7l8-4 8 4v14"/><path d="M9 21v-6h6v6"/><path d="M9 10h6M12 7v6"/></svg>
                            <span>Use the email your facility registered with, or the one your staff invitation was sent to.</span>
                        </div>
                        <p class="auth-foot">
                            Want to list your facility?
                            <a href="{{ route('auth.registerOrganization') }}" class="auth-link">Register your organization</a>
                        </p>
                    </div>

                    <div class="auth-note" data-show-for="admin" @if($activePortal !== 'admin') hidden @endif>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 2 4 5v6c0 5 3.4 8.7 8 11 4.6-2.3 8-6 8-11V5l-8-3Z"/><rect x="9.5" y="11" width="5" height="4" rx="1"/><path d="M12 11V9.5"/></svg>
                        <span>Admin access is granted by an existing system administrator. Contact your team if you need an account.</span>
                    </div>
                </form>

                <div class="auth-switch">
                    <p class="mb-0" data-show-for="donor organization" @if($activePortal === 'admin') hidden @endif>
                        Administrator? <button type="button" class="auth-link auth-link--button" data-switch-portal="admin">Sign in here</button>
                    </p>
                    <p class="mb-0" data-show-for="admin" @if($activePortal !== 'admin') hidden @endif>
                        <button type="button" class="auth-link auth-link--button" data-switch-portal="donor">&larr; Back to donor and organization login</button>
                    </p>
                </div>
            </div>
        </div>

    </div>

    @push('scripts')
        <script nonce="{{ Vite::cspNonce() }}">
            (function () {
                const portals = @json($portals);
                const card = document.querySelector('.auth-login');
                const form = document.getElementById('loginForm');
                const portalInput = document.getElementById('loginPortal');
                const tabs = Array.from(document.querySelectorAll('.auth-tab'));
                const email = document.getElementById('login-email');
                const password = document.getElementById('login-password');
                const brandCopy = document.querySelector('[data-brand-copy]');
                const submit = form.querySelector('.auth-submit');

                // Sections that only belong to some portals
                function showSections(portal) {
                    document.querySelectorAll('[data-show-for]').forEach((el) => {
                        el.hidden = ! el.dataset.showFor.split(' ').includes(portal);
                    });
                }

                function setText(id, text) {
                    const el = document.getElementById(id);
                    if (el) el.textContent = text;
                }

                function selectPortal(portal, { focusTab = false } = {}) {
                    if (! portals[portal]) return;
                    const copy = portals[portal];
                    const previous = card.dataset.portal;

                    card.dataset.portal = portal;
                    portalInput.value = portal;

                    tabs.forEach((tab) => {
                        const active = tab.dataset.portal === portal;
                        tab.setAttribute('aria-selected', active ? 'true' : 'false');
                        tab.tabIndex = active || (portal === 'admin' && tab.dataset.portal === 'donor') ? 0 : -1;
                        if (active && focusTab) tab.focus();
                    });

                    setText('authFormTitle', copy.title);
                    setText('authFormSubtitle', copy.subtitle);
                    setText('emailLabel', copy.emailLabel);
                    email.placeholder = copy.placeholder;
                    showSections(portal);

                    // Brand panel: a short fade so the headline change is noticed but never jumps
                    if (brandCopy && previous !== portal) {
                        brandCopy.classList.add('is-swapping');
                        setTimeout(() => {
                            setText('authBrandHeadline', copy.headline);
                            setText('authBrandSubtext', copy.subtext);
                            brandCopy.classList.remove('is-swapping');
                        }, 140);
                    }
                }

                tabs.forEach((tab, index) => {
                    tab.addEventListener('click', () => selectPortal(tab.dataset.portal));
                    // Arrow keys move between tabs, as screen-reader and keyboard users expect
                    tab.addEventListener('keydown', (event) => {
                        if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') return;
                        event.preventDefault();
                        const next = tabs[(index + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length];
                        selectPortal(next.dataset.portal, { focusTab: true });
                    });
                });

                document.querySelectorAll('[data-switch-portal]').forEach((button) => {
                    button.addEventListener('click', () => {
                        selectPortal(button.dataset.switchPortal);
                        email.focus();
                    });
                });

                showSections(card.dataset.portal);

                // Show / hide password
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

                // Caps Lock warning, the most common cause of a wrong password
                const capsHint = document.getElementById('capsHint');
                ['keydown', 'keyup'].forEach((type) => password.addEventListener(type, (event) => {
                    if (typeof event.getModifierState !== 'function') return;
                    capsHint.textContent = event.getModifierState('CapsLock') ? 'Caps Lock is on' : '';
                }));
                password.addEventListener('blur', () => { capsHint.textContent = ''; });

                // Our own required-field check, so the message matches the rest of the page
                form.addEventListener('submit', (event) => {
                    const empty = [email, password].find((input) => input.value.trim() === '');
                    if (empty) {
                        event.preventDefault();
                        const field = empty.closest('.auth-field');
                        field.classList.remove('has-error');
                        void field.offsetWidth; // restart the shake
                        field.classList.add('has-error');
                        empty.classList.add('is-invalid');
                        empty.focus();
                        return;
                    }

                    // One tap is enough: show progress and block a second submit on slow connections
                    submit.disabled = true;
                    submit.classList.add('is-loading');
                    submit.querySelector('.auth-submit__label').textContent = 'Logging in…';
                });

                [email, password].forEach((input) => input.addEventListener('input', () => {
                    input.classList.remove('is-invalid');
                    input.closest('.auth-field').classList.remove('has-error');
                }));

                // Coming back with the browser's Back button must not leave the button stuck
                window.addEventListener('pageshow', () => {
                    submit.disabled = false;
                    submit.classList.remove('is-loading');
                    submit.querySelector('.auth-submit__label').textContent = 'Log in';
                });
            })();
        </script>
    @endpush

</x-guest-layout>
