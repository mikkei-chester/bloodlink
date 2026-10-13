<x-guest-layout>
    @php
        // After a failed submit: put the name back, and open on the step that has the first problem.
        [$oldFirst, $oldLast] = array_pad(explode(' ', (string) old('name'), 2), 2, '');
        $errorStep = match (true) {
            $errors->hasAny(['name', 'email', 'phone', 'city']) => 1,
            $errors->hasAny(['blood_type', 'id_document']) => 2,
            $errors->has('password') => 3,
            $errors->has('terms') => 4,
            default => 1,
        };
    @endphp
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

<div class="auth-shell">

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
                <span class="auth-brand__eyebrow"><span class="auth-brand__live-dot"></span> Your next act of kindness starts here</span>
                <h1 id="registerBrandHeadline">Give a little.<br>Change a life.</h1>
                <p id="registerBrandSubtext">Create your BloodLink account and take the first step toward making urgent care possible for someone in your community.</p>
            </div>

            <div class="wz-stepper">
                <div class="wz-side-item is-active" data-side="1" data-goto="1" role="button" tabindex="0" aria-label="Go to step 1">
                    <span class="wz-side-num"><span class="num">1</span>
                    </span>
                    <div><p class="wz-side-title">Personal Information</p><p class="wz-side-sub">Your name, email &amp; phone</p></div>
                </div>
                <div class="wz-side-item" data-side="2" data-goto="2" role="button" tabindex="0" aria-label="Go to step 2">
                    <span class="wz-side-num"><span class="num">2</span>
                    </span>
                    <div><p class="wz-side-title">Donor Verification</p><p class="wz-side-sub">Optional — become a donor</p></div>
                </div>
                <div class="wz-side-item" data-side="3" data-goto="3" role="button" tabindex="0" aria-label="Go to step 3">
                    <span class="wz-side-num"><span class="num">3</span>
                    </span>
                    <div><p class="wz-side-title">Create Password</p><p class="wz-side-sub">Secure your account</p></div>
                </div>
                <div class="wz-side-item" data-side="4" data-goto="4" role="button" tabindex="0" aria-label="Go to step 4">
                    <span class="wz-side-num"><span class="num">4</span>
                    </span>
                    <div><p class="wz-side-title">Review &amp; Submit</p><p class="wz-side-sub">Confirm registration</p></div>
                </div>
            </div>


            <div class="auth-brand__register-quote">
                <span class="auth-brand__quote-mark">“</span>
                <p>One donation can save up to three lives. Your first step can be someone else's second chance.</p>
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
                <h2 class="fw-bold mb-1" id="wzStepTitle">Personal Information</h2>
                <p class="text-secondary mb-3" id="wzStepSub">Let's start with your basic details.</p>

                <div class="wz-progress"><div id="wzProgressBar"></div></div>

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

                <form id="signupForm" method="POST" action="{{ route('register') }}" enctype="multipart/form-data">
                    @csrf

                    <!-- STEP 1: PERSONAL INFO -->
                    <div class="wz-step" data-step="1">
                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label for="first_name" class="form-label small fw-semibold">First name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="first_name" placeholder="Juan" value="{{ $oldFirst }}" required autofocus>
                            </div>
                            <div class="col-sm-6">
                                <label for="last_name" class="form-label small fw-semibold">Last name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="last_name" placeholder="Dela Cruz" value="{{ $oldLast }}" required>
                            </div>
                        </div>
                        <input type="hidden" id="name" name="name" value="{{ old('name') }}">

                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">Email address <span class="text-danger">*</span></label>
                            <div class="input-icon-group">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                                <input id="email" type="email" class="form-control" name="email" value="{{ old('email') }}" placeholder="you@example.com" required autocomplete="username">
                            </div>
                            <div id="emailTaken" class="small text-danger mt-1 d-none" role="alert">
                                This email address can't be used for a new account. If it is yours,
                                <a href="{{ route('login') }}" class="fw-semibold text-brand">log in</a> or
                                <a href="{{ route('password.request') }}" class="fw-semibold text-brand">reset your password</a>.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="phone" class="form-label small fw-semibold">Phone number</label>
                            <div class="input-icon-group">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.9.7 2.7a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.4-1.4a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.8 2z"/></svg>
                                <input type="tel" class="form-control" id="phone" name="phone" value="{{ old('phone') }}" placeholder="0917 123 4567" inputmode="tel" autocomplete="tel"
                                       pattern="^(\+63|0)[\d\s\-().]{9,16}$" title="A Philippine number, like 0917 123 4567 or +63 917 123 4567">
                            </div>
                            <div class="form-text small">Optional. A Philippine number, so a blood bank can reach you.</div>
                        </div>

                        <div class="mb-3">
                            <label for="city" class="form-label small fw-semibold">City or municipality <span class="text-danger">*</span></label>
                            <div class="input-icon-group">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.6"/></svg>
                                <input type="text" class="form-control" id="city" name="city" value="{{ old('city') }}" placeholder="e.g. Panabo City" required autocomplete="address-level2">
                            </div>
                        </div>

                        <div class="wz-nav">
                            <button type="button" class="btn btn-brand fw-bold px-4 py-2 rounded-3 ms-auto" data-next="2">Next: Donor Verification &rarr;</button>
                        </div>
                    </div>

                    <!-- STEP 2: DONOR VERIFICATION (OPTIONAL) -->
                    <div class="wz-step d-none" data-step="2">
                        <div class="wz-callout wz-callout-blue">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><path d="M12 8v5m0 3h.01"/></svg>
                            <span>This step is completely optional. Skip it if you only want to request blood — you can become a donor later from your dashboard.</span>
                        </div>

                        <div class="mb-3 mt-4">
                            <label for="blood_type" class="form-label small fw-semibold">Blood type <span class="text-secondary fw-normal">(optional)</span></label>
                            <select class="form-select" id="blood_type" name="blood_type">
                                <option selected value="">I don't know</option>
                                <option value="A+">A+</option>
                                <option value="A-">A-</option>
                                <option value="B+">B+</option>
                                <option value="B-">B-</option>
                                <option value="AB+">AB+</option>
                                <option value="AB-">AB-</option>
                                <option value="O+">O+</option>
                                <option value="O-">O-</option>
                            </select>
                            <div class="form-text small mt-2">
                                <i class="bi bi-info-circle"></i> This is self-reported and won't be treated as verified until you submit a donor card or ID for review.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Donor Verification Document <span class="text-secondary fw-normal">(optional)</span></label>
                            <label class="rf-file">
                                <input type="file" id="id_document" name="id_document" accept=".pdf,.jpg,.jpeg,.png">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#a63a2e" stroke-width="1.6"><path d="M12 16V4m0 0 4 4m-4-4L8 8"/><path d="M4 15v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/></svg>
                                <div class="rf-file-name">Click to upload your ID or donor card</div>
                                <div class="rf-file-hint">PDF, JPG, or PNG · Max 5MB</div>
                            </label>
                        </div>

                        <div class="wz-nav">
                            <button type="button" class="btn btn-outline-secondary fw-bold px-4 py-2 rounded-3" data-back="1">&larr; Back</button>
                            <button type="button" class="btn btn-brand fw-bold px-4 py-2 rounded-3 ms-auto" data-next="3">Next: Create Password &rarr;</button>
                        </div>
                    </div>

                    <!-- STEP 3: PASSWORD -->
                    <div class="wz-step d-none" data-step="3">
                        <div class="mb-2">
                            <label for="password" class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
                            <div class="input-icon-group position-relative">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                                <input id="password" type="password" class="form-control" name="password" placeholder="Create a password" required autocomplete="new-password">
                                <button type="button" class="toggle-password" id="togglePassword" aria-label="Show password" aria-pressed="false">
                                    <svg class="eye-icon eye-icon--closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 10.7a2 2 0 0 0 2.7 2.7"/><path d="M9.9 5.2A11.8 11.8 0 0 1 12 5c7 0 11 7 11 7a19.2 19.2 0 0 1-3.1 3.8"/><path d="M6.1 6.1C3.1 8.1 1 12 1 12s4 7 11 7c1 0 2-.1 2.9-.4"/></svg>
                                    <svg class="eye-icon eye-icon--open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                            <div class="d-flex align-items-center gap-2 mt-2">
                                <div class="strength-bar"><span id="strengthFill"></span></div>
                                <span class="small text-secondary" id="strengthLabel">Weak</span>
                            </div>
                            <ul class="list-unstyled small mt-2 mb-0" id="pwRules">
                                <li data-rule="length"><span class="pw-tick">&#9675;</span> At least 8 characters</li>
                                <li data-rule="case"><span class="pw-tick">&#9675;</span> An upper case and a lower case letter</li>
                                <li data-rule="number"><span class="pw-tick">&#9675;</span> A number</li>
                            </ul>
                        </div>

                        <div class="mb-2">
                            <label for="password_confirmation" class="form-label small fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                            <div class="input-icon-group">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                                <input id="password_confirmation" type="password" class="form-control" name="password_confirmation" placeholder="Re-enter your password" required autocomplete="new-password">
                                <button type="button" class="toggle-password" id="togglePasswordConfirmation" aria-label="Show password" aria-pressed="false">
                                    <svg class="eye-icon eye-icon--closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 10.7a2 2 0 0 0 2.7 2.7"/><path d="M9.9 5.2A11.8 11.8 0 0 1 12 5c7 0 11 7 11 7a19.2 19.2 0 0 1-3.1 3.8"/><path d="M6.1 6.1C3.1 8.1 1 12 1 12s4 7 11 7c1 0 2-.1 2.9-.4"/></svg>
                                    <svg class="eye-icon eye-icon--open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                        </div>
                        <p id="pwMismatch" class="small text-danger d-none mb-2">Passwords do not match.</p>

                        <div class="wz-nav">
                            <button type="button" class="btn btn-outline-secondary fw-bold px-4 py-2 rounded-3" data-back="2">&larr; Back</button>
                            <button type="button" class="btn btn-brand fw-bold px-4 py-2 rounded-3 ms-auto" data-next="4">Next: Review &amp; Submit &rarr;</button>
                        </div>
                    </div>

                    <!-- STEP 4: REVIEW & SUBMIT -->
                    <div class="wz-step d-none" data-step="4">
                        <div class="wz-review-card">
                            <div class="wz-review-head"><h6>Personal Information</h6><button type="button" class="wz-edit" data-goto="1">Edit</button></div>
                            <div class="wz-review-row"><span class="k">Name</span><span class="v" id="rvName">—</span></div>
                            <div class="wz-review-row"><span class="k">Email</span><span class="v" id="rvEmail">—</span></div>
                            <div class="wz-review-row"><span class="k">Phone</span><span class="v" id="rvPhone">—</span></div>
                            <div class="wz-review-row"><span class="k">City</span><span class="v" id="rvCity">—</span></div>
                        </div>

                        <div class="wz-review-card">
                            <div class="wz-review-head"><h6>Donor Verification</h6><button type="button" class="wz-edit" data-goto="2">Edit</button></div>
                            <div class="wz-review-row"><span class="k">Blood Type</span><span class="v" id="rvBloodType">—</span></div>
                            <div class="wz-review-row"><span class="k">Document</span><span class="v" id="rvDocument">—</span></div>
                        </div>

                        <div class="form-check mb-4">
                            <input id="terms" name="terms" value="1" type="checkbox" class="form-check-input" required>
                            <label for="terms" class="form-check-label small text-secondary">
                                I agree to the <a href="{{ route('terms') }}" target="_blank" rel="noopener" class="fw-semibold text-brand">Terms of Service</a> and <a href="{{ route('privacy') }}" target="_blank" rel="noopener" class="fw-semibold text-brand">Privacy Policy</a>.
                            </label>
                        </div>

                        <div class="wz-nav">
                            <button type="button" class="btn btn-outline-secondary fw-bold px-4 py-2 rounded-3" data-back="3">&larr; Back</button>
                            <button type="submit" class="btn btn-brand fw-bold px-4 py-2 rounded-3 ms-auto">Create Account</button>
                        </div>
                    </div>

                </form>

                <p class="text-center small text-secondary mt-4 mb-0" id="wzSignInLink">
                    Already have an account? <a href="{{ route('login') }}" class="fw-semibold text-brand">Log in</a>
                </p>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const form = document.getElementById('signupForm');
            const steps = [...form.querySelectorAll('.wz-step')];
            const sideItems = [...document.querySelectorAll('.wz-side-item')];
            const chip = document.getElementById('wzStepChip');
            const title = document.getElementById('wzStepTitle');
            const sub = document.getElementById('wzStepSub');
            const bar = document.getElementById('wzProgressBar');
            const STEP_COUNT = 4;
            let maxReached = 1;

            const META = {
                1: ['Personal Information', "Let's start with your basic details."],
                2: ['Donor Verification', 'Optional — attach a document to also register as a donor.'],
                3: ['Create Password', 'Secure your account with a strong password.'],
                4: ['Review & Submit', 'Please review your information before creating your account.'],
            };

            function showStep(n) {
                steps.forEach(s => s.classList.toggle('d-none', +s.dataset.step !== n));
                chip.textContent = `Step ${n} of ${STEP_COUNT}`;
                title.textContent = META[n][0];
                sub.textContent = META[n][1];
                bar.style.width = (n / STEP_COUNT * 100) + '%';
                sideItems.forEach(it => {
                    const s = +it.dataset.side;
                    const locked = s > maxReached;
                    it.classList.toggle('is-active', s === n);
                    it.classList.toggle('is-done', s < n);
                    it.classList.toggle('is-locked', locked);
                    it.setAttribute('aria-disabled', locked ? 'true' : 'false');
                });
                if (n === STEP_COUNT) buildReview();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }

            function validateStep(n) {
                const step = steps[n - 1];
                const invalid = [...step.querySelectorAll('input:not([type=file]), select, textarea')].find(el => el.hasAttribute('required') && !el.checkValidity());
                if (invalid) { invalid.reportValidity(); invalid.focus(); return false; }
                return true;
            }

            // Step 1 asks the server whether the email is free before moving on.
            const emailInput = document.getElementById('email');
            const emailTaken = document.getElementById('emailTaken');
            emailInput.addEventListener('input', () => emailTaken.classList.add('d-none'));

            async function emailIsFree() {
                try {
                    const res = await fetch(@json(route('register.check-email')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                        },
                        body: JSON.stringify({ email: emailInput.value }),
                    });
                    if (!res.ok) return true; // could not ask; the final submit still checks
                    return (await res.json()).available;
                } catch (e) {
                    return true;
                }
            }

            form.querySelectorAll('[data-next]').forEach(btn => btn.addEventListener('click', async () => {
                const n = +btn.dataset.next;
                if (n === 4) {
                    const pw = form.password.value;
                    const pwc = form.password_confirmation.value;
                    const msg = document.getElementById('pwMismatch');
                    if (!passwordMeetsRules(pw)) { form.password.focus(); return; }
                    if (pw !== pwc) { msg.classList.remove('d-none'); form.password_confirmation.focus(); return; }
                    msg.classList.add('d-none');
                }
                const currentStep = +steps.find(s => !s.classList.contains('d-none')).dataset.step;
                if (!validateStep(currentStep)) return;

                if (currentStep === 1) {
                    btn.disabled = true;
                    const free = await emailIsFree();
                    btn.disabled = false;
                    if (!free) {
                        emailTaken.classList.remove('d-none');
                        emailInput.focus();
                        return;
                    }
                }

                maxReached = Math.max(maxReached, n);
                showStep(n);
            }));
            form.querySelectorAll('[data-back]').forEach(btn => btn.addEventListener('click', () => showStep(+btn.dataset.back)));
            document.querySelectorAll('.wz-edit[data-goto]').forEach(btn => btn.addEventListener('click', () => showStep(+btn.dataset.goto)));
            sideItems.forEach(item => item.addEventListener('click', () => {
                const target = +item.dataset.goto;
                if (target <= maxReached) showStep(target);
            }));

            // Sync first/last name into hidden `name` field
            form.addEventListener('submit', () => {
                const first = document.getElementById('first_name').value.trim();
                const last = document.getElementById('last_name').value.trim();
                document.getElementById('name').value = `${first} ${last}`.trim();
            });

            // File dropzone label update
            const idDocInput = document.getElementById('id_document');
            if (idDocInput) {
                idDocInput.addEventListener('change', () => {
                    const nameEl = idDocInput.closest('.rf-file').querySelector('.rf-file-name');
                    nameEl.textContent = idDocInput.files[0] ? idDocInput.files[0].name : 'Click to upload your ID or donor card';
                });
            }

            // Left-side steps are direct navigation controls, including keyboard access.
            // After a failed submit the form opens on the step that has the problem.
            const errorStep = @json($errorStep);
            if (errorStep > 1) maxReached = STEP_COUNT;
            showStep(errorStep);

            sideItems.forEach(item => item.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    const target = +item.dataset.goto;
                    if (target <= maxReached) showStep(target);
                }
            }));

            // Password show/hide for both password fields.
            const passwordInput = document.getElementById('password');
            document.querySelectorAll('.toggle-password').forEach((toggleBtn) => {
                toggleBtn.addEventListener('click', () => {
                    const input = toggleBtn.closest('.input-icon-group').querySelector('input');
                    const show = input.type === 'password';
                    input.type = show ? 'text' : 'password';
                    toggleBtn.classList.toggle('is-visible', show);
                    toggleBtn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                    toggleBtn.setAttribute('aria-pressed', show ? 'true' : 'false');
                });
            });

            // The same three rules the server checks.
            const pwRuleTests = {
                length: (v) => v.length >= 8,
                case: (v) => /[a-z]/.test(v) && /[A-Z]/.test(v),
                number: (v) => /[0-9]/.test(v),
            };
            function passwordMeetsRules(value) {
                let ok = true;
                document.querySelectorAll('#pwRules [data-rule]').forEach((li) => {
                    const pass = pwRuleTests[li.dataset.rule](value);
                    li.style.color = pass ? '#2f7a42' : (value.length ? '#a63a2e' : '');
                    li.querySelector('.pw-tick').innerHTML = pass ? '&#10003;' : '&#9675;';
                    if (!pass) ok = false;
                });
                return ok;
            }
            passwordInput.addEventListener('input', () => passwordMeetsRules(passwordInput.value));

            // Password strength meter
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
                    { width: '0%', color: '#e9dcd2', label: 'Weak' },
                    { width: '30%', color: '#d99a3a', label: 'Weak' },
                    { width: '55%', color: '#d99a3a', label: 'Fair' },
                    { width: '80%', color: '#4d9a5f', label: 'Good' },
                    { width: '100%', color: '#2f7a42', label: 'Strong' }
                ];
                const level = levels[val.length === 0 ? 0 : score];
                strengthFill.style.width = level.width;
                strengthFill.style.background = level.color;
                strengthLabel.textContent = val.length === 0 ? '' : level.label;
            });

            // Review builder
            function buildReview() {
                const first = document.getElementById('first_name').value.trim();
                const last = document.getElementById('last_name').value.trim();
                document.getElementById('rvName').textContent = `${first} ${last}`.trim() || '—';
                document.getElementById('rvEmail').textContent = document.getElementById('email').value || '—';
                document.getElementById('rvPhone').textContent = document.getElementById('phone').value || 'Not provided';
                document.getElementById('rvCity').textContent = document.getElementById('city').value || '—';

                const bloodType = document.getElementById('blood_type');
                document.getElementById('rvBloodType').textContent = bloodType.value || "I don't know";

                const doc = document.getElementById('id_document');
                document.getElementById('rvDocument').textContent = doc.files[0] ? doc.files[0].name : 'Not attached — registering as requester only';
            }
        })();
    </script>
</x-guest-layout>