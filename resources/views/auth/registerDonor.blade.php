<x-guest-layout>
    <link rel="stylesheet" href="{{ asset('css/landingPage.css') }}">

    <div class="auth-shell">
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
                <span>{{ strtoupper(config('app.name', 'BloodLink')) }}</span>
            </a>

            <div class="auth-brand__content">
                <span class="auth-brand__eyebrow"><span class="auth-brand__live-dot"></span> Your next act of kindness starts here</span>
                <h1 id="registerBrandHeadline">Give a little.<br>Change a life.</h1>
                <p id="registerBrandSubtext">Join a community of donors who make urgent care possible for neighbors, families, and patients across the country.</p>

                <div class="auth-brand__quote">
                    <span class="auth-brand__quote-mark">“</span>
                    <p>One donation can save up to three lives. Your first step can be someone else's second chance.</p>
                    <span class="auth-brand__quote-rule"></span>
                </div>
            </div>

            <div class="auth-brand__footer"><span>BloodLink community</span><span class="auth-brand__footer-line"></span><span>&copy; {{ date('Y') }}</span></div>
        </aside>

        <div class="auth-form-panel auth-form-panel--register col-lg-7 col-12">
            <div class="auth-card auth-register-card">
                <h2 class="fw-bold mb-1">Register as a Donor</h2>
                <p class="text-secondary mb-4">Join our life-saving donor network.</p>

                <x-auth-session-status class="mb-4" :status="session('status')" />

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

                <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data">
                    @csrf

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Phone</label>
                            <input type="tel" name="phone" class="form-control" value="{{ old('phone') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">City</label>
                            <input type="text" name="city" class="form-control" value="{{ old('city') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Province</label>
                            <input type="text" name="province" class="form-control" value="{{ old('province') }}">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                            <input type="password" name="password_confirmation" class="form-control" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Blood Type <span class="text-danger">*</span></label>
                        <select name="blood_type" class="form-select" required>
                            <option value="">Select blood type</option>
                            @foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $type)
                                <option value="{{ $type }}" {{ old('blood_type') === $type ? 'selected' : '' }}>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Last Donation Date (optional)</label>
                        <input type="date" name="last_donation_date" class="form-control" value="{{ old('last_donation_date') }}">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Verification Document (ID / donor card) <span class="text-danger">*</span></label>
                        <input type="file" name="id_document" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                        <div class="form-text small">PDF, JPG, or PNG · Max 5MB</div>
                    </div>

                    <div class="form-check mb-4">
                        <input type="checkbox" name="terms" value="1" class="form-check-input" id="terms" required>
                        <label for="terms" class="form-check-label small text-secondary">
                            I confirm that the information provided is accurate, and I agree to the
                            <a href="#" class="fw-semibold text-brand">terms of service</a>.
                        </label>
                    </div>

                    <button type="submit" class="btn btn-brand fw-bold w-100 py-2 rounded-3">Register as Donor</button>
                </form>

                <p class="text-center small text-secondary mt-4 mb-0">
                    Already registered?
                    <a href="{{ route('login') }}" class="fw-semibold text-brand">Sign in</a>
                </p>
            </div>
        </div>
    </div>
</x-guest-layout>