<x-guest-layout>
    <link rel="stylesheet" href="{{ asset('css/landingPage.css') }}">

    <style>
        .wz-stepper { display:flex; flex-direction:column; margin-top:2.2rem; }
        .wz-side-item { display:flex; gap:.9rem; align-items:flex-start; padding:.85rem 0; position:relative; opacity:.55; transition:opacity .25s; }
        .wz-side-item:not(:last-child)::before { content:''; position:absolute; left:16px; top:52px; bottom:-6px; width:2px; background:rgba(255,255,255,.25); }
        .wz-side-num { width:34px; height:34px; border-radius:50%; border:2px solid rgba(255,255,255,.55); color:#fff; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:.9rem; flex-shrink:0; background:transparent; position:relative; z-index:1; transition:all .25s; }
        .wz-side-num .check { display:none; }
        .wz-side-item.is-active { opacity:1; }
        .wz-side-item.is-active .wz-side-num { background:#fff; color:#7a231d; border-color:#fff; box-shadow:0 4px 14px rgba(0,0,0,.25); }
        .wz-side-item.is-done { opacity:.9; }
        .wz-side-item.is-done .wz-side-num { background:rgba(255,255,255,.18); border-color:transparent; }
        .wz-side-item.is-done .wz-side-num .num { display:none; }
        .wz-side-item.is-done .wz-side-num .check { display:block; }
        .wz-side-title { color:#fff; font-weight:600; font-size:.95rem; margin:0; line-height:34px; }
        .wz-side-sub { color:rgba(255,255,255,.6); font-size:.78rem; margin:0; }
        .wz-chip { display:inline-flex; align-items:center; gap:.4rem; background:#fbeae8; color:#7a231d; font-size:.75rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; padding:.3rem .8rem; border-radius:99px; margin-bottom:.9rem; }
        .wz-progress { height:6px; background:#f3e4e2; border-radius:99px; overflow:hidden; margin-bottom:1.6rem; }
        .wz-progress > div { height:100%; background:linear-gradient(90deg,#7a231d,#a63a2e); border-radius:99px; transition:width .4s ease; }
        .wz-step { animation:wzFade .35s ease; }
        @keyframes wzFade { from { opacity:0; transform:translateY(10px); } to { opacity:1; transform:none; } }
        .wz-nav { display:flex; gap:.75rem; margin-top:1.6rem; }
        .wz-review-card { border:1px solid #eee0de; border-radius:16px; padding:1.2rem 1.3rem; margin-bottom:1.1rem; background:#fff; }
        .wz-review-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:.6rem; }
        .wz-review-head h6 { font-weight:700; margin:0; color:#3d2b29; }
        .wz-edit { border:none; background:none; color:#7a231d; font-size:.82rem; font-weight:700; text-decoration:underline; padding:0; }
        .wz-review-row { display:flex; justify-content:space-between; gap:1.2rem; padding:.45rem 0; border-bottom:1px dashed #f0e6e5; font-size:.9rem; }
        .wz-review-row:last-child { border-bottom:0; }
        .wz-review-row .k { color:#8b7f7d; min-width:45%; }
        .wz-review-row .v { font-weight:600; text-align:right; word-break:break-word; }
        .rf-file { display:block; border:1.5px dashed #d9c6c3; border-radius:14px; background:#fdf7f6; padding:1.1rem 1rem; text-align:center; cursor:pointer; transition:border-color .2s, background .2s; }
        .rf-file:hover { border-color:#a63a2e; background:#fdf1ef; }
        .rf-file input { display:none; }
        .rf-file-name { font-size:.88rem; font-weight:600; color:#7a231d; }
        .rf-file-hint { font-size:.76rem; color:#9b8f8d; margin-top:.15rem; }
        .wz-callout { display:flex; gap:.75rem; border-radius:12px; padding:.9rem 1rem; font-size:.88rem; line-height:1.45; margin-top:1.1rem; }
        .wz-callout-blue { background:#eef4ff; border:1px solid #c9dbfc; color:#1e4fd8; }
    </style>

    <div class="auth-shell">

        <!-- LEFT BRAND PANEL + STEPPER -->
        <div class="auth-brand col-lg-5 d-none d-lg-flex" style="flex-direction:column;">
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

            <div class="wz-stepper" style="position:relative; z-index:1;">
                <div class="wz-side-item is-active" data-side="1">
                    <span class="wz-side-num"><span class="num">1</span>
                        <svg class="check" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    </span>
                    <div><p class="wz-side-title">Personal Information</p><p class="wz-side-sub">Your name, email &amp; phone</p></div>
                </div>
                <div class="wz-side-item" data-side="2">
                    <span class="wz-side-num"><span class="num">2</span>
                        <svg class="check" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    </span>
                    <div><p class="wz-side-title">Donor Verification</p><p class="wz-side-sub">Optional — become a donor</p></div>
                </div>
                <div class="wz-side-item" data-side="3">
                    <span class="wz-side-num"><span class="num">3</span>
                        <svg class="check" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    </span>
                    <div><p class="wz-side-title">Create Password</p><p class="wz-side-sub">Secure your account</p></div>
                </div>
                <div class="wz-side-item" data-side="4">
                    <span class="wz-side-num"><span class="num">4</span>
                        <svg class="check" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    </span>
                    <div><p class="wz-side-title">Review &amp; Submit</p><p class="wz-side-sub">Confirm registration</p></div>
                </div>
            </div>

            <div style="flex:1;"></div>

            <div class="quote-card" style="position:relative; z-index:1;">
                <span class="d-block fw-bold mb-1" style="font-size:2rem; line-height:1; color:rgba(255,255,255,.4);">&ldquo;</span>
                <p class="small mb-0" style="opacity:.9;">One donation can save up to three lives.</p>
            </div>

            <p class="small mt-4 mb-0" style="color:rgba(255,255,255,.55); position:relative; z-index:1;">&copy; {{ date('Y') }} {{ config('app.name', 'BloodLink') }}. All rights reserved.</p>
        </div>

        <!-- RIGHT FORM PANEL -->
        <div class="auth-form-panel col-lg-7 col-12">
            <div class="auth-card" style="max-width:640px;">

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

                <div class="wz-progress"><div id="wzProgressBar" style="width:25%;"></div></div>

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
                                <input type="text" class="form-control" id="first_name" placeholder="Jane" value="{{ old('first_name') }}" required autofocus>
                            </div>
                            <div class="col-sm-6">
                                <label for="last_name" class="form-label small fw-semibold">Last name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="last_name" placeholder="Doe" value="{{ old('last_name') }}" required>
                            </div>
                        </div>
                        <input type="hidden" id="name" name="name" value="{{ old('name') }}">

                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">Email address <span class="text-danger">*</span></label>
                            <div class="input-icon-group">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                                <input id="email" type="email" class="form-control" name="email" value="{{ old('email') }}" placeholder="you@example.com" required autocomplete="username">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="phone" class="form-label small fw-semibold">Phone number</label>
                            <div class="input-icon-group">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.9.7 2.7a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.4-1.4a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.8 2z"/></svg>
                                <input type="tel" class="form-control" id="phone" name="phone" value="{{ old('phone') }}" placeholder="+1 (555) 000-0000">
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
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#a63a2e" stroke-width="1.6" style="margin-bottom:.3rem;"><path d="M12 16V4m0 0 4 4m-4-4L8 8"/><path d="M4 15v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/></svg>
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
                                <input id="password" type="password" class="form-control" name="password" placeholder="Create a password" required autocomplete="new-password" style="padding-right:2.6rem;">
                                <button type="button" class="toggle-password" id="togglePassword" aria-label="Show password">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                            <div class="d-flex align-items-center gap-2 mt-2">
                                <div class="strength-bar"><span id="strengthFill"></span></div>
                                <span class="small text-secondary" id="strengthLabel" style="width:60px;">Weak</span>
                            </div>
                        </div>

                        <div class="mb-2">
                            <label for="password_confirmation" class="form-label small fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                            <div class="input-icon-group">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                                <input id="password_confirmation" type="password" class="form-control" name="password_confirmation" placeholder="Re-enter your password" required autocomplete="new-password">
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
                        </div>

                        <div class="wz-review-card">
                            <div class="wz-review-head"><h6>Donor Verification</h6><button type="button" class="wz-edit" data-goto="2">Edit</button></div>
                            <div class="wz-review-row"><span class="k">Blood Type</span><span class="v" id="rvBloodType">—</span></div>
                            <div class="wz-review-row"><span class="k">Document</span><span class="v" id="rvDocument">—</span></div>
                        </div>

                        <div class="form-check mb-4">
                            <input id="terms" type="checkbox" class="form-check-input" required>
                            <label for="terms" class="form-check-label small text-secondary">
                                I agree to the <a href="#" class="fw-semibold text-brand">Terms of Service</a> and <a href="#" class="fw-semibold text-brand">Privacy Policy</a>.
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
                    it.classList.toggle('is-active', s === n);
                    it.classList.toggle('is-done', s < n);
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

            form.querySelectorAll('[data-next]').forEach(btn => btn.addEventListener('click', () => {
                const n = +btn.dataset.next;
                if (n === 4) {
                    const pw = form.password.value;
                    const pwc = form.password_confirmation.value;
                    const msg = document.getElementById('pwMismatch');
                    if (pw !== pwc) { msg.classList.remove('d-none'); form.password_confirmation.focus(); return; }
                    msg.classList.add('d-none');
                }
                const currentStep = +steps.find(s => !s.classList.contains('d-none')).dataset.step;
                if (validateStep(currentStep)) showStep(n);
            }));
            form.querySelectorAll('[data-back]').forEach(btn => btn.addEventListener('click', () => showStep(+btn.dataset.back)));
            document.querySelectorAll('[data-goto]').forEach(btn => btn.addEventListener('click', () => showStep(+btn.dataset.goto)));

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

            // Password show/hide
            const toggleBtn = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            toggleBtn.addEventListener('click', () => {
                const isPassword = passwordInput.type === 'password';
                passwordInput.type = isPassword ? 'text' : 'password';
            });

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

                const bloodType = document.getElementById('blood_type');
                document.getElementById('rvBloodType').textContent = bloodType.value || "I don't know";

                const doc = document.getElementById('id_document');
                document.getElementById('rvDocument').textContent = doc.files[0] ? doc.files[0].name : 'Not attached — registering as requester only';
            }
        })();
    </script>
</x-guest-layout>