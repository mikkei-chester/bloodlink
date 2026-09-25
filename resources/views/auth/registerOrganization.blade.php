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
                <h1 class="fw-bold mb-3" style="font-size:2.3rem; line-height:1.2;">List your facility.<br>Save more lives.</h1>
                <p class="mb-4" style="color:rgba(255,255,255,.8); max-width:26rem;">
                    Join the network of hospitals, clinics, and blood banks coordinating donations and blood requests in real time.
                </p>

                <div class="quote-card">
                    <span class="d-block fw-bold mb-1" style="font-size:2rem; line-height:1; color:rgba(255,255,255,.4);">&ldquo;</span>
                    <p class="small mb-0" style="opacity:.9;">Every facility connected means faster help for the patients who need it most.</p>
                </div>
            </div>

            <p class="small mb-0" style="color:rgba(255,255,255,.55); position:relative; z-index:1;">&copy; {{ date('Y') }} {{ config('app.name', 'BloodLink') }}. All rights reserved.</p>
        </div>

        <!-- RIGHT FORM PANEL -->
        <div class="auth-form-panel col-lg-7 col-12">
            <div class="auth-card" style="max-width:560px;">

                <!-- mobile-only brand mark -->
                <a href="{{ url('/') }}" class="d-lg-none d-flex align-items-center gap-2 fw-bold text-decoration-none mb-4 justify-content-center">
                    <svg width="30" height="30" viewBox="0 0 34 34" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M17 3C9 3 3 8.8 3 16.2c0 8.4 8 12.6 14 14.6 6-2 14-6.2 14-14.6C31 8.8 25 3 17 3Z" fill="#7a231d"/>
                        <circle cx="17" cy="14.5" r="3.4" fill="#fff"/>
                        <path d="M17 18.2c-3.4 0-6.2 2-6.2 5.6h12.4c0-3.6-2.8-5.6-6.2-5.6Z" fill="#fff"/>
                    </svg>
                    <span class="text-brand">{{ strtoupper(config('app.name', 'BloodLink')) }}</span>
                </a>

                <h2 class="fw-bold mb-1">Register your organization</h2>
                <p class="text-secondary mb-4">Create an account for your hospital, clinic, or blood bank.</p>

                <!-- Session Status -->
                <x-auth-session-status class="mb-4" :status="session('status')" />

                <form method="POST" action="{{ route('auth.registerOrganization') }}">
                    @csrf

                    <!-- Organization Name -->
                    <div class="mb-3">
                        <label for="name" class="form-label small fw-semibold">Organization name</label>
                        <div class="input-icon-group">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 21V7l8-4 8 4v14"/><path d="M9 21v-6h6v6"/><path d="M9 10h6M12 7v6"/></svg>
                            <input id="name"
                                   type="text"
                                   class="form-control"
                                   name="name"
                                   value="{{ old('name') }}"
                                   placeholder="e.g. City General Hospital"
                                   required autofocus autocomplete="organization">
                        </div>
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <!-- Type + License -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="type" class="form-label small fw-semibold">Organization type</label>
                            <select id="type" name="type" class="form-select" required>
                                <option value="" disabled {{ old('type') ? '' : 'selected' }}>Select type</option>
                                <option value="hospital"   {{ old('type') == 'hospital'   ? 'selected' : '' }}>Hospital</option>
                                <option value="clinic"     {{ old('type') == 'clinic'     ? 'selected' : '' }}>Clinic</option>
                                <option value="blood_bank" {{ old('type') == 'blood_bank' ? 'selected' : '' }}>Blood Bank</option>
                                <option value="ngo"        {{ old('type') == 'ngo'        ? 'selected' : '' }}>NGO / Charity</option>
                                <option value="other"      {{ old('type') == 'other'      ? 'selected' : '' }}>Other</option>
                            </select>
                            <x-input-error :messages="$errors->get('type')" class="mt-2" />
                        </div>
                        <div class="col-md-6">
                            <label for="license_number" class="form-label small fw-semibold">License / Reg. no.</label>
                            <input id="license_number"
                                   type="text"
                                   class="form-control"
                                   name="license_number"
                                   value="{{ old('license_number') }}"
                                   placeholder="e.g. DOH-2024-00123"
                                   required>
                            <x-input-error :messages="$errors->get('license_number')" class="mt-2" />
                        </div>
                    </div>

                    <!-- Email + Phone -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="email" class="form-label small fw-semibold">Email address</label>
                            <div class="input-icon-group">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                                <input id="email"
                                       type="email"
                                       class="form-control"
                                       name="email"
                                       value="{{ old('email') }}"
                                       placeholder="org@example.com"
                                       required autocomplete="username">
                            </div>
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label small fw-semibold">Phone</label>
                            <div class="input-icon-group">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/></svg>
                                <input id="phone"
                                       type="tel"
                                       class="form-control"
                                       name="phone"
                                       value="{{ old('phone') }}"
                                       placeholder="+63 912 345 6789"
                                       required autocomplete="tel">
                            </div>
                            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                        </div>
                    </div>

                    <!-- Address -->
                    <div class="mb-3">
                        <label for="address" class="form-label small fw-semibold">Street address</label>
                        <div class="input-icon-group">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 21s-7-5.5-7-11a7 7 0 0 1 14 0c0 5.5-7 11-7 11Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                            <input id="address"
                                   type="text"
                                   class="form-control"
                                   name="address"
                                   value="{{ old('address') }}"
                                   placeholder="Building, street, barangay"
                                   required autocomplete="street-address">
                        </div>
                        <x-input-error :messages="$errors->get('address')" class="mt-2" />
                    </div>

                    <!-- City + Province -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="city" class="form-label small fw-semibold">City / Municipality</label>
                            <input id="city"
                                   type="text"
                                   class="form-control"
                                   name="city"
                                   value="{{ old('city') }}"
                                   placeholder="e.g. Quezon City"
                                   required autocomplete="address-level2">
                            <x-input-error :messages="$errors->get('city')" class="mt-2" />
                        </div>
                        <div class="col-md-6">
                            <label for="province" class="form-label small fw-semibold">Province</label>
                            <input id="province"
                                   type="text"
                                   class="form-control"
                                   name="province"
                                   value="{{ old('province') }}"
                                   placeholder="e.g. Metro Manila"
                                   required autocomplete="address-level1">
                            <x-input-error :messages="$errors->get('province')" class="mt-2" />
                        </div>
                    </div>

                    <!-- Password + Confirm -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="password" class="form-label small fw-semibold">Password</label>
                            <div class="input-icon-group position-relative">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                                <input id="password"
                                       type="password"
                                       class="form-control"
                                       name="password"
                                       placeholder="Create a password"
                                       required autocomplete="new-password"
                                       style="padding-right:2.6rem;">
                                <button type="button" class="toggle-password" aria-label="Show password">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                            <x-input-error :messages="$errors->get('password')" class="mt-2" />
                        </div>
                        <div class="col-md-6">
                            <label for="password_confirmation" class="form-label small fw-semibold">Confirm password</label>
                            <div class="input-icon-group position-relative">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="m9.5 15 2 2 3.5-3.5"/></svg>
                                <input id="password_confirmation"
                                       type="password"
                                       class="form-control"
                                       name="password_confirmation"
                                       placeholder="Repeat password"
                                       required autocomplete="new-password"
                                       style="padding-right:2.6rem;">
                                <button type="button" class="toggle-password" aria-label="Show password">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
                        </div>
                    </div>

                    <!-- Terms -->
                    <div class="form-check mb-4">
                        <input id="terms" type="checkbox" class="form-check-input" name="terms" value="1" required {{ old('terms') ? 'checked' : '' }}>
                        <label for="terms" class="form-check-label small text-secondary">
                            I confirm my organization is authorized to request and manage blood supplies, and I agree to the
                            <a href="#" class="fw-semibold text-brand">terms of service</a>.
                        </label>
                        <x-input-error :messages="$errors->get('terms')" class="mt-2" />
                    </div>

                    <button type="submit" class="btn btn-brand fw-bold w-100 py-2 rounded-3 mb-3">
                        Create Organization Account
                    </button>

                    <p class="text-center small text-secondary mb-0">
                        Already registered?
                        <a href="{{ route('login', ['portal' => 'organization']) }}" class="fw-semibold text-brand">Sign in</a>
                    </p>
                </form>

            </div>
        </div>

    </div>

    <script>
        // Show/hide password for both password fields
        document.querySelectorAll('.toggle-password').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = btn.parentElement.querySelector('input');
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            });
        });
    </script>

</x-guest-layout>