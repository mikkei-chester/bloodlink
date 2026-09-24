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
                <h1 class="fw-bold mb-3" style="font-size:2.3rem; line-height:1.2;">Join the movement.</h1>
                <p class="mb-4" style="color:rgba(255,255,255,.8); max-width:26rem;">
                    Create your donor account and start making an impact — one appointment, one donation, one life at a time.
                </p>

                <div class="d-flex flex-column gap-3">
                    <div class="perk-row">
                        <div class="perk-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        <p class="small mb-0" style="color:rgba(255,255,255,.85);">Track your donation history and impact in one place</p>
                    </div>
                    <div class="perk-row">
                        <div class="perk-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        <p class="small mb-0" style="color:rgba(255,255,255,.85);">Get notified when your blood type is urgently needed</p>
                    </div>
                    <div class="perk-row">
                        <div class="perk-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                        <p class="small mb-0" style="color:rgba(255,255,255,.85);">Book and manage appointments in a couple of taps</p>
                    </div>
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

                <h2 class="fw-bold mb-1">Create your account</h2>
                <p class="text-secondary mb-4">Join thousands of donors helping patients in need.</p>

                <form id="signupForm" method="POST" action="{{ route('register') }}">
                    @csrf

                    <!-- Visual First / Last name -> synced into the single hidden `name` field on submit -->
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="first_name" class="form-label small fw-semibold">First name</label>
                            <input type="text" class="form-control" id="first_name" placeholder="Jane"
                                   value="{{ old('first_name') }}" required autofocus>
                        </div>
                        <div class="col-sm-6">
                            <label for="last_name" class="form-label small fw-semibold">Last name</label>
                            <input type="text" class="form-control" id="last_name" placeholder="Doe"
                                   value="{{ old('last_name') }}" required>
                        </div>
                    </div>
                    {{-- Hidden field actually submitted to the backend, matches RegisterController's `name` validation --}}
                    <input type="hidden" id="name" name="name" value="{{ old('name') }}">
                    <x-input-error :messages="$errors->get('name')" class="mb-3" />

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
                                   required autocomplete="username">
                        </div>
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    <!-- Phone / Blood type (visual only for now — not yet wired to the backend) -->
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="phone" class="form-label small fw-semibold">Phone number</label>
                            <div class="input-icon-group">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.9.7 2.7a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.4-1.4a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.8 2z"/></svg>
                                <input type="tel" class="form-control" id="phone" placeholder="+1 (555) 000-0000">
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <label for="bloodType" class="form-label small fw-semibold">Blood type <span class="text-secondary fw-normal">(optional)</span></label>
                            <select class="form-select" id="bloodType">
                                <option selected value="">I don't know</option>
                                <option>O+</option>
                                <option>O&minus;</option>
                                <option>A+</option>
                                <option>A&minus;</option>
                                <option>B+</option>
                                <option>B&minus;</option>
                                <option>AB+</option>
                                <option>AB&minus;</option>
                            </select>
                        </div>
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
                                   placeholder="Create a password"
                                   required autocomplete="new-password"
                                   style="padding-right:2.6rem;">
                            <button type="button" class="toggle-password" id="togglePassword" aria-label="Show password">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                        <div class="d-flex align-items-center gap-2 mt-2">
                            <div class="strength-bar"><span id="strengthFill"></span></div>
                            <span class="small text-secondary" id="strengthLabel" style="width:60px;">Weak</span>
                        </div>
                        <x-input-error :messages="$errors->get('password')" class="mt-2" />
                    </div>

                    <!-- Confirm Password -->
                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label small fw-semibold">{{ __('Confirm Password') }}</label>
                        <div class="input-icon-group">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                            <input id="password_confirmation"
                                   type="password"
                                   class="form-control"
                                   name="password_confirmation"
                                   placeholder="Re-enter your password"
                                   required autocomplete="new-password">
                        </div>
                        <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
                    </div>

                    <div class="mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="terms" required>
                            <label class="form-check-label small text-secondary" for="terms">
                                I agree to the <a href="#" class="fw-semibold text-brand">Terms of Service</a> and <a href="#" class="fw-semibold text-brand">Privacy Policy</a>
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-brand fw-bold w-100 py-2 rounded-3 mb-3">{{ __('Create Account') }}</button>

                    <div class="divider mb-3">or sign up with</div>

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
                        Already have an account?
                        <a href="{{ route('login') }}" class="fw-semibold text-brand">Log in</a>
                    </p>
                </form>

            </div>
        </div>

    </div>

    <script>
        // Sync visual First/Last name into the single hidden `name` field
        // the backend actually validates and stores.
        document.getElementById('signupForm').addEventListener('submit', () => {
            const first = document.getElementById('first_name').value.trim();
            const last = document.getElementById('last_name').value.trim();
            document.getElementById('name').value = `${first} ${last}`.trim();
        });

        // Show/hide password — pure UI, doesn't touch form submission
        const toggleBtn = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        toggleBtn.addEventListener('click', () => {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            toggleBtn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
        });

        // Simple password strength meter — visual only, doesn't affect
        // Laravel's own password validation rules on submit.
        const strengthFill = document.getElementById('strengthFill');
        const strengthLabel = document.getElementById('strengthLabel');
        passwordInput.addEventListener('input', () => {
            const val = passwordInput.value;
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
            const level = levels[val.length === 0 ? 0 : score];
            strengthFill.style.width = level.width;
            strengthFill.style.background = level.color;
            strengthLabel.textContent = val.length === 0 ? '' : level.label;
        });
    </script>

</x-guest-layout>