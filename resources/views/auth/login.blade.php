<x-guest-layout>
    <link rel="stylesheet" href="{{ asset('css/landingPage.css') }}"> 
    <div class="auth-shell">

        <!-- LEFT BRAND PANEL -->
        <div class="auth-brand col-lg-5 d-none d-lg-flex">
            <div class="bg-shape" style="width:260px; height:260px; top:-80px; left:-80px;"></div>
            <div class="bg-shape" style="width:340px; height:340px; bottom:-120px; right:-100px;"></div>

            <a href="{{ url('/') }}" class="d-flex align-items-center gap-2 text-white fw-bold text-decoration-none" style="position:relative; z-index:1;">
                <svg width="32" height="32" viewBox="0 0 34 34" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M17 3C9 3 3 8.8 3 16.2c0 8.4 8 12.6 14 14.6 6-2 14-6.2 14-14.6C31 8.8 25 3 17 3Z" fill="#fff"/>
                    <circle cx="17" cy="14.5" r="3.4" fill="#7a231d"/>
                    <path d="M17 18.2c-3.4 0-6.2 2-6.2 5.6h12.4c0-3.6-2.8-5.6-6.2-5.6Z" fill="#7a231d"/>
                </svg>
                <span>{{ strtoupper(config('app.name', 'BloodLink')) }}</span>
            </a>

            <div style="position:relative; z-index:1;">
                <h1 class="fw-bold mb-3" style="font-size:2.3rem; line-height:1.2;">Welcome back, hero.</h1>
                <p class="mb-4" style="color:rgba(255,255,255,.8); max-width:26rem;">
                    Sign in to track your donations, manage appointments, and see the difference you're making across your community.
                </p>

                <div class="quote-card">
                    <span class="d-block fw-bold mb-1" style="font-size:2rem; line-height:1; color:rgba(255,255,255,.4);">&ldquo;</span>
                    <p class="small mb-0" style="opacity:.9;">One donation can save up to three lives. Every appointment you keep matters.</p>
                </div>
            </div>

            <p class="small mb-0" style="color:rgba(255,255,255,.55); position:relative; z-index:1;">&copy; {{ date('Y') }} {{ config('app.name', 'BloodLink') }}. All rights reserved.</p>
        </div>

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

                <h2 class="fw-bold mb-1">Log in to your account</h2>
                <p class="text-secondary mb-4">Enter your details to continue saving lives.</p>

                <!-- Session Status -->
                <x-auth-session-status class="mb-4" :status="session('status')" />

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <!-- Email Address -->
                    <div class="mb-3">
                        <label for="email" class="form-label small fw-semibold">{{ __('Email address') }}</label>
                        <div class="input-icon-group">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                            <input id="email"
                                   type="email"
                                   class="form-control"
                                   name="email"
                                   value="{{ old('email') }}"
                                   placeholder="you@example.com"
                                   required autofocus autocomplete="username">
                        </div>
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    <!-- Password -->
                    <div class="mb-2">
                        <label for="password" class="form-label small fw-semibold">{{ __('Password') }}</label>
                        <div class="input-icon-group position-relative">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                            <input id="password"
                                   type="password"
                                   class="form-control"
                                   name="password"
                                   placeholder="Enter your password"
                                   required autocomplete="current-password"
                                   style="padding-right:2.6rem;">
                            <button type="button" class="toggle-password" id="togglePassword" aria-label="Show password">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                        <x-input-error :messages="$errors->get('password')" class="mt-2" />
                    </div>

                    <!-- Remember Me / Forgot Password -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check">
                            <input id="remember_me" type="checkbox" class="form-check-input" name="remember">
                            <label for="remember_me" class="form-check-label small text-secondary">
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

            </div>
        </div>

    </div>

    <script>
        // Show/hide password — pure UI, doesn't touch form submission or auth logic
        const toggleBtn = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        toggleBtn.addEventListener('click', () => {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            toggleBtn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
        });
    </script>

</x-guest-layout>