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
        // A browser never keeps a chosen file across a page load, so say so when one was probably chosen.
        $reattach = $errors->any() && (filled(old('blood_type')) || $errors->has('id_document'));
        $bloodTypes = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
    @endphp

    @push('head')
        <link rel="stylesheet" href="{{ asset('css/landingPage.css') }}">
    @endpush

    <div class="auth-shell signup-page">

        <!-- LEFT BRAND PANEL + STEPPER (large screens) -->
        <aside class="auth-brand auth-brand--redesign auth-brand--register col-lg-5 d-none d-lg-flex" aria-labelledby="registerBrandHeadline">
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

            <div class="auth-brand__content auth-brand__content--register">
                <h1 id="registerBrandHeadline">Give a little.<br>Change a life.</h1>
                <p id="registerBrandSubtext">Create your BloodLink account and take the first step toward making urgent care possible for someone in your community.</p>
            </div>

            <div class="wz-stepper">
                @foreach ([1 => ['About you', 'Name, email, phone and city'], 2 => ['Donor card', 'Optional: become a donor'], 3 => ['Password', 'Keep your account safe'], 4 => ['Review', 'Check and create your account']] as $n => [$stepTitle, $stepSub])
                    <div class="wz-side-item {{ $n === 1 ? 'is-active' : '' }}" data-side="{{ $n }}" data-goto="{{ $n }}" role="button" tabindex="0" aria-label="Go to step {{ $n }}: {{ $stepTitle }}">
                        <span class="wz-side-num"><span class="num">{{ $n }}</span></span>
                        <div><p class="wz-side-title">{{ $stepTitle }}</p><p class="wz-side-sub">{{ $stepSub }}</p></div>
                    </div>
                @endforeach
            </div>

            <div class="auth-brand__footer"><span>BloodLink community</span><span class="auth-brand__footer-line"></span><span>&copy; {{ date('Y') }}</span></div>
        </aside>

        <!-- RIGHT FORM PANEL -->
        <div class="auth-form-panel auth-form-panel--register col-lg-7 col-12">
            <div class="auth-card auth-login auth-register-card">

                @include('auth.partials.app-back')
                <a href="{{ url('/') }}" class="d-lg-none d-flex align-items-center gap-2 fw-bold text-decoration-none mb-3 justify-content-center">
                    <x-brand-mark size="30" style="color:#7A231D;" />
                    <span class="text-brand">{{ strtoupper(config('app.name', 'BloodLink')) }}</span>
                </a>

                <p class="reg-step-count" id="wzStepChip">Step 1 of 4</p>
                <h2 class="fw-bold mb-1" id="wzStepTitle" tabindex="-1">About you</h2>
                <p class="auth-subtitle mb-3" id="wzStepSub">Let's start with your basic details.</p>

                <div class="wz-progress" aria-hidden="true"><div id="wzProgressBar"></div></div>

                @if ($errors->any())
                    <div class="reg-alert" role="alert">
                        <i class="ph-fill ph-warning-circle" aria-hidden="true"></i>
                        <span>Please check the {{ $errors->count() === 1 ? 'field' : 'fields' }} marked below.</span>
                    </div>
                @endif

                <form id="signupForm" method="POST" action="{{ route('register') }}" enctype="multipart/form-data" novalidate>
                    @csrf

                    <!-- STEP 1: ABOUT YOU -->
                    <div class="wz-step" data-step="1">
                        <div class="row g-3 mb-3">
                            <div class="col-sm-6 auth-field">
                                <label for="first_name" class="form-label">First name <span class="reg-req" aria-hidden="true">*</span></label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror" id="first_name" placeholder="Juan" value="{{ $oldFirst }}" required autofocus autocomplete="given-name">
                            </div>
                            <div class="col-sm-6 auth-field">
                                <label for="last_name" class="form-label">Last name <span class="reg-req" aria-hidden="true">*</span></label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror" id="last_name" placeholder="Dela Cruz" value="{{ $oldLast }}" required autocomplete="family-name">
                            </div>
                            <x-input-error :messages="$errors->get('name')" class="col-12 mt-1" role="alert" />
                        </div>
                        <input type="hidden" id="name" name="name" value="{{ old('name') }}">

                        <div class="mb-3 auth-field">
                            <label for="email" class="form-label">Email address <span class="reg-req" aria-hidden="true">*</span></label>
                            <div class="input-icon-group">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                                <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" placeholder="you@example.com" required autocomplete="email" inputmode="email"
                                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                            </div>
                            <x-input-error :messages="$errors->get('email')" class="mt-2" id="email-error" role="alert" />
                            <div id="emailTaken" class="text-danger mt-2 d-none" role="alert">
                                This email address can't be used for a new account. If it is yours,
                                <a href="{{ route('login') }}" class="auth-link">log in</a> or
                                <a href="{{ route('password.request') }}" class="auth-link">reset your password</a>.
                            </div>
                            {{-- Filled from the email check when this browser is already signed in. --}}
                            <div id="emailSignedIn" class="text-danger mt-2 d-none" role="alert"></div>
                        </div>

                        <div class="mb-3 auth-field">
                            <label for="phone" class="form-label">Phone number <span class="reg-optional">(optional)</span></label>
                            <div class="input-icon-group">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.9.7 2.7a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.4-1.4a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.8 2z"/></svg>
                                <input type="tel" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone') }}" placeholder="0917 123 4567" inputmode="tel" autocomplete="tel"
                                       pattern="^(\+63|0)[\d\s\-\(\)\.]{9,16}$" aria-describedby="phoneHint">
                            </div>
                            <div class="reg-hint" id="phoneHint">A Philippine number, like 0917 123 4567 or +63 917 123 4567, so a blood bank can reach you.</div>
                            <x-input-error :messages="$errors->get('phone')" class="mt-2" role="alert" />
                        </div>

                        <div class="mb-3 auth-field">
                            <label for="city" class="form-label">City or municipality <span class="reg-req" aria-hidden="true">*</span></label>
                            <div class="input-icon-group">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.6"/></svg>
                                <input type="text" class="form-control @error('city') is-invalid @enderror" id="city" name="city" value="{{ old('city') }}" placeholder="e.g. Panabo City" required autocomplete="address-level2" list="ph-places" aria-describedby="cityHint">
                            </div>
                            @include('partials.place-options')
                            <div class="reg-hint" id="cityHint">Type a few letters, then pick your city or town from the list. Used to show drives near you and to tell you when your blood type is needed nearby.</div>
                            <x-input-error :messages="$errors->get('city')" class="mt-2" role="alert" />
                        </div>

                        <div class="wz-nav">
                            <button type="button" class="btn btn-brand auth-submit ms-auto" data-next="2">
                                <span class="auth-submit__spinner" aria-hidden="true"></span>
                                <span class="auth-submit__label">Next: donor card</span> <i class="ph ph-arrow-right" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <!-- STEP 2: DONOR CARD (OPTIONAL) -->
                    <div class="wz-step d-none" data-step="2">
                        <div class="auth-note mb-3">
                            <i class="ph ph-info" aria-hidden="true"></i>
                            <span>Optional. Skip it if you only want to request blood; you can become a donor later from your dashboard.</span>
                        </div>

                        @if ($reattach)
                            <div class="reg-alert reg-alert--soft mb-3" role="note">
                                <i class="ph ph-paperclip" aria-hidden="true"></i>
                                <span>Please attach your document again. For your safety, browsers don't keep a chosen file when the page reloads.</span>
                            </div>
                        @endif

                        <div class="mb-3 auth-field">
                            <label class="form-label" for="id_document">ID or donor card <span class="reg-optional">(optional)</span></label>
                            <label class="rf-file reg-file @error('id_document') is-invalid @enderror" id="docDrop">
                                <input type="file" id="id_document" name="id_document" accept=".pdf,.jpg,.jpeg,.png">
                                <i class="ph ph-upload-simple reg-file-icon" aria-hidden="true"></i>
                                <div class="rf-file-name" id="docName">Choose a photo or PDF of your ID or donor card</div>
                                <div class="rf-file-hint">PDF, JPG or PNG, up to 5 MB</div>
                            </label>
                            <button type="button" class="auth-link auth-link--button reg-remove" id="docRemove" hidden><i class="ph ph-x" aria-hidden="true"></i> Remove file</button>
                            <p class="text-danger mt-2 mb-0" id="docError" role="alert" hidden></p>
                            <x-input-error :messages="$errors->get('id_document')" class="mt-2" role="alert" />
                        </div>

                        <fieldset class="mb-3 auth-field" id="bloodTypeField">
                            <legend class="form-label">Your blood type <span class="reg-optional" id="bloodTypeNeed">(needed with a document)</span></legend>
                            <div class="reg-types @error('blood_type') is-invalid @enderror" role="radiogroup" aria-describedby="bloodTypeHint">
                                @foreach ($bloodTypes as $type)
                                    <label class="reg-type">
                                        <input type="radio" name="blood_type" value="{{ $type }}" @checked(old('blood_type') === $type)>
                                        <span>{{ $type }}</span>
                                    </label>
                                @endforeach
                                <label class="reg-type reg-type--wide">
                                    <input type="radio" name="blood_type" value="" @checked(blank(old('blood_type')))>
                                    <span>I don't know</span>
                                </label>
                            </div>
                            <div class="reg-hint" id="bloodTypeHint">Saved with your donor card. A blood bank confirms it when you donate.</div>
                            <p class="text-danger mt-2 mb-0" id="bloodTypeError" role="alert" hidden>Choose your blood type to go with the document.</p>
                            <x-input-error :messages="$errors->get('blood_type')" class="mt-2" role="alert" />
                        </fieldset>

                        <div class="wz-nav">
                            <button type="button" class="btn auth-back" data-back="1"><i class="ph ph-arrow-left" aria-hidden="true"></i> Back</button>
                            <button type="button" class="auth-link auth-link--button reg-skip ms-auto" id="skipDonor">Skip, I only want to request blood</button>
                            <button type="button" class="btn btn-brand auth-submit" data-next="3">Next: password <i class="ph ph-arrow-right" aria-hidden="true"></i></button>
                        </div>
                    </div>

                    <!-- STEP 3: PASSWORD -->
                    <div class="wz-step d-none" data-step="3">
                        <div class="mb-3 auth-field">
                            <label for="password" class="form-label">Password <span class="reg-req" aria-hidden="true">*</span></label>
                            <div class="input-icon-group position-relative">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                                <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" placeholder="Create a password" required autocomplete="new-password" aria-describedby="pwRules">
                                <button type="button" class="toggle-password" aria-label="Show password" aria-pressed="false">
                                    <svg class="eye-icon eye-icon--closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 10.7a2 2 0 0 0 2.7 2.7"/><path d="M9.9 5.2A11.8 11.8 0 0 1 12 5c7 0 11 7 11 7a19.2 19.2 0 0 1-3.1 3.8"/><path d="M6.1 6.1C3.1 8.1 1 12 1 12s4 7 11 7c1 0 2-.1 2.9-.4"/></svg>
                                    <svg class="eye-icon eye-icon--open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                            {{-- One measure, the same three rules the server checks (Password::defaults()). --}}
                            <div class="reg-meter" id="pwMeter" data-score="0" aria-hidden="true"><span></span><span></span><span></span></div>
                            <ul class="reg-rules" id="pwRules">
                                <li data-rule="length"><i class="ph ph-circle" aria-hidden="true"></i> At least 8 characters</li>
                                <li data-rule="case"><i class="ph ph-circle" aria-hidden="true"></i> An upper case and a lower case letter</li>
                                <li data-rule="number"><i class="ph ph-circle" aria-hidden="true"></i> A number</li>
                            </ul>
                            <x-input-error :messages="$errors->get('password')" class="mt-2" role="alert" />
                        </div>

                        <div class="mb-2 auth-field">
                            <label for="password_confirmation" class="form-label">Type it again <span class="reg-req" aria-hidden="true">*</span></label>
                            <div class="input-icon-group position-relative">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                                <input id="password_confirmation" type="password" class="form-control" name="password_confirmation" placeholder="Re-enter your password" required autocomplete="new-password" aria-describedby="pwMatch">
                                <button type="button" class="toggle-password" aria-label="Show password" aria-pressed="false">
                                    <svg class="eye-icon eye-icon--closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 10.7a2 2 0 0 0 2.7 2.7"/><path d="M9.9 5.2A11.8 11.8 0 0 1 12 5c7 0 11 7 11 7a19.2 19.2 0 0 1-3.1 3.8"/><path d="M6.1 6.1C3.1 8.1 1 12 1 12s4 7 11 7c1 0 2-.1 2.9-.4"/></svg>
                                    <svg class="eye-icon eye-icon--open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                            <p class="reg-match" id="pwMatch" aria-live="polite"></p>
                        </div>

                        <div class="wz-nav">
                            <button type="button" class="btn auth-back" data-back="2"><i class="ph ph-arrow-left" aria-hidden="true"></i> Back</button>
                            <button type="button" class="btn btn-brand auth-submit ms-auto" data-next="4">Next: review <i class="ph ph-arrow-right" aria-hidden="true"></i></button>
                        </div>
                    </div>

                    <!-- STEP 4: REVIEW -->
                    <div class="wz-step d-none" data-step="4">
                        <div class="wz-review-card">
                            <div class="wz-review-head"><h3 class="reg-review-title">About you</h3><button type="button" class="wz-edit" data-goto="1">Edit</button></div>
                            <div class="wz-review-row"><span class="k">Name</span><span class="v" id="rvName">—</span></div>
                            <div class="wz-review-row"><span class="k">Email</span><span class="v" id="rvEmail">—</span></div>
                            <div class="wz-review-row"><span class="k">Phone</span><span class="v" id="rvPhone">—</span></div>
                            <div class="wz-review-row"><span class="k">City</span><span class="v" id="rvCity">—</span></div>
                        </div>

                        <div class="wz-review-card">
                            <div class="wz-review-head"><h3 class="reg-review-title">Donor card</h3><button type="button" class="wz-edit" data-goto="2">Edit</button></div>
                            <div class="wz-review-row"><span class="k">Document</span><span class="v" id="rvDocument">—</span></div>
                            <div class="wz-review-row"><span class="k">Blood type</span><span class="v" id="rvBloodType">—</span></div>
                        </div>

                        <div class="form-check mb-1 auth-field">
                            <input id="terms" name="terms" value="1" type="checkbox" class="form-check-input @error('terms') is-invalid @enderror" required @checked(old('terms'))>
                            <label for="terms" class="form-check-label">
                                I agree to the <a href="{{ route('terms') }}" target="_blank" rel="noopener" class="auth-link">Terms of Service</a> and <a href="{{ route('privacy') }}" target="_blank" rel="noopener" class="auth-link">Privacy Policy</a>.
                            </label>
                        </div>
                        <p class="text-danger mb-0" id="termsError" role="alert" hidden>Tick the box to agree before creating your account.</p>
                        <x-input-error :messages="$errors->get('terms')" class="mt-1" role="alert" />

                        <div class="wz-nav">
                            <button type="button" class="btn auth-back" data-back="3"><i class="ph ph-arrow-left" aria-hidden="true"></i> Back</button>
                            <button type="submit" class="btn btn-brand auth-submit ms-auto" id="createAccount">
                                <span class="auth-submit__spinner" aria-hidden="true"></span>
                                <span class="auth-submit__label">Create account</span>
                            </button>
                        </div>
                    </div>

                </form>

                <p class="auth-foot mt-4" id="wzSignInLink">
                    Already have an account? <a href="{{ route('login') }}" class="auth-link">Log in</a>
                </p>
            </div>
        </div>
    </div>

    @push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        (function () {
            const form = document.getElementById('signupForm');
            const steps = [...form.querySelectorAll('.wz-step')];
            const sideItems = [...document.querySelectorAll('.wz-side-item')];
            const chip = document.getElementById('wzStepChip');
            const title = document.getElementById('wzStepTitle');
            const sub = document.getElementById('wzStepSub');
            const bar = document.getElementById('wzProgressBar');
            const STEP_COUNT = 4;
            const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
            let maxReached = 1;

            const META = {
                1: ['About you', "Let's start with your basic details."],
                2: ['Donor card', 'Optional: attach your ID or donor card to also register as a donor.'],
                3: ['Password', 'Choose a password to keep your account safe.'],
                4: ['Review', 'Check your details, then create your account.'],
            };

            const currentStep = () => +steps.find((s) => !s.classList.contains('d-none')).dataset.step;

            function showStep(n, { focus = true } = {}) {
                steps.forEach((s) => s.classList.toggle('d-none', +s.dataset.step !== n));
                chip.textContent = `Step ${n} of ${STEP_COUNT}`;
                title.textContent = META[n][0];
                sub.textContent = META[n][1];
                bar.style.width = (n / STEP_COUNT * 100) + '%';
                sideItems.forEach((it) => {
                    const s = +it.dataset.side;
                    const locked = s > maxReached;
                    it.classList.toggle('is-active', s === n);
                    it.classList.toggle('is-done', s < n);
                    it.classList.toggle('is-locked', locked);
                    it.setAttribute('aria-disabled', locked ? 'true' : 'false');
                    it.setAttribute('aria-current', s === n ? 'step' : 'false');
                });
                if (n === STEP_COUNT) buildReview();
                if (focus) {
                    window.scrollTo({ top: 0, behavior: still ? 'auto' : 'smooth' });
                    title.focus({ preventScroll: true });
                }
            }

            // Busy state for a button while the page waits (email check, account creation)
            function busy(button, label) {
                const text = button.querySelector('.auth-submit__label');
                if (label) {
                    button.dataset.idle = text.textContent;
                    text.textContent = label;
                    button.classList.add('is-loading');
                    button.disabled = true;
                } else {
                    text.textContent = button.dataset.idle || text.textContent;
                    button.classList.remove('is-loading');
                    button.disabled = false;
                }
            }

            function flag(input, on) {
                input.classList.toggle('is-invalid', on);
                const field = input.closest('.auth-field');
                if (!field) return;
                field.classList.remove('has-error');
                if (on) { void field.offsetWidth; field.classList.add('has-error'); }
            }

            function validateStep(n) {
                const step = steps[n - 1];
                const fields = [...step.querySelectorAll('input:not([type=file]):not([type=radio]):not([type=hidden])')];
                const invalid = fields.filter((el) => (el.required && el.value.trim() === '') || !el.checkValidity());
                fields.forEach((el) => flag(el, invalid.includes(el)));
                if (invalid.length) { invalid[0].focus(); return false; }
                return true;
            }
            form.querySelectorAll('.form-control').forEach((el) => el.addEventListener('input', () => flag(el, false)));

            // ---------- Step 1: phone tidied as you type (accepts 09… and +63…) ----------
            const phone = document.getElementById('phone');
            function formatPhone(value) {
                const plus = value.trim().startsWith('+');
                const d = value.replace(/\D/g, '');
                if (plus && d.startsWith('63')) {
                    const r = d.slice(2);
                    return ('+63 ' + [r.slice(0, 3), r.slice(3, 6), r.slice(6, 10)].filter(Boolean).join(' ')).trim();
                }
                if (d.startsWith('0')) return [d.slice(0, 4), d.slice(4, 7), d.slice(7, 11)].filter(Boolean).join(' ');
                return value;
            }
            phone.addEventListener('input', () => {
                if (phone.selectionStart === phone.value.length) phone.value = formatPhone(phone.value);
            });
            phone.addEventListener('blur', () => { phone.value = formatPhone(phone.value); });

            // ---------- Step 1: is the email free? ----------
            const emailInput = document.getElementById('email');
            const emailTaken = document.getElementById('emailTaken');
            const emailSignedIn = document.getElementById('emailSignedIn');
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
                    // This browser signed in after the page was opened (another tab, say): the
                    // sign-up would be refused, so say so now (RefuseSignUpWhileSignedIn).
                    if (res.status === 409) {
                        const body = await res.json().catch(() => ({}));
                        if (body.signed_in) return { signedIn: body.message };
                    }
                    if (!res.ok) return true; // could not ask; the final submit still checks
                    return (await res.json()).available;
                } catch (e) {
                    return true;
                }
            }

            // ---------- Step 2: document and blood type ----------
            const doc = document.getElementById('id_document');
            const docDrop = document.getElementById('docDrop');
            const docName = document.getElementById('docName');
            const docRemove = document.getElementById('docRemove');
            const docError = document.getElementById('docError');
            const typeError = document.getElementById('bloodTypeError');
            const typesBox = document.querySelector('.reg-types');
            const MAX_BYTES = 5 * 1024 * 1024;
            const chosenType = () => (form.querySelector('input[name="blood_type"]:checked') || {}).value || '';

            function showDoc() {
                const file = doc.files[0];
                docError.hidden = true;
                docDrop.classList.remove('is-invalid');
                if (file && file.size > MAX_BYTES) {
                    docError.textContent = 'That file is larger than 5 MB. Choose a smaller photo or PDF.';
                    docError.hidden = false;
                    docDrop.classList.add('is-invalid');
                }
                docDrop.classList.toggle('has-file', !!file);
                docName.textContent = file ? file.name : 'Choose a photo or PDF of your ID or donor card';
                docRemove.hidden = !file;
            }
            doc.addEventListener('change', showDoc);
            docRemove.addEventListener('click', () => { doc.value = ''; showDoc(); typeError.hidden = true; typesBox.classList.remove('is-invalid'); });
            form.querySelectorAll('input[name="blood_type"]').forEach((r) => r.addEventListener('change', () => { typeError.hidden = true; typesBox.classList.remove('is-invalid'); }));

            function donorStepOk() {
                if (!doc.files[0]) return true;
                if (doc.files[0].size > MAX_BYTES) { docDrop.focus(); return false; }
                if (!chosenType()) {
                    typeError.hidden = false;
                    typesBox.classList.add('is-invalid');
                    form.querySelector('input[name="blood_type"]').focus();
                    return false;
                }
                return true;
            }

            document.getElementById('skipDonor').addEventListener('click', () => {
                doc.value = '';
                showDoc();
                maxReached = Math.max(maxReached, 3);
                showStep(3);
            });

            // ---------- Step 3: password rules and match, live ----------
            const passwordInput = document.getElementById('password');
            const confirmInput = document.getElementById('password_confirmation');
            const meter = document.getElementById('pwMeter');
            const match = document.getElementById('pwMatch');
            const pwRuleTests = {
                length: (v) => v.length >= 8,
                case: (v) => /[a-z]/.test(v) && /[A-Z]/.test(v),
                number: (v) => /[0-9]/.test(v),
            };
            function passwordMeetsRules(value) {
                let met = 0;
                document.querySelectorAll('#pwRules [data-rule]').forEach((li) => {
                    const pass = pwRuleTests[li.dataset.rule](value);
                    const icon = li.querySelector('i');
                    if (pass !== li.classList.contains('is-met')) {
                        li.classList.toggle('is-met', pass);
                        icon.className = pass ? 'ph-fill ph-check-circle' : 'ph ph-circle';
                    }
                    if (pass) met++;
                });
                meter.dataset.score = met;
                return met === 3;
            }
            function showMatch() {
                const a = passwordInput.value, b = confirmInput.value;
                if (!b) { match.textContent = ''; match.className = 'reg-match'; return; }
                const same = a === b;
                match.textContent = same ? 'Passwords match' : 'Not the same yet';
                match.className = 'reg-match ' + (same ? 'is-ok' : 'is-bad');
            }
            passwordInput.addEventListener('input', () => { passwordMeetsRules(passwordInput.value); showMatch(); });
            confirmInput.addEventListener('input', showMatch);

            // ---------- Moving between steps ----------
            form.querySelectorAll('[data-next]').forEach((btn) => btn.addEventListener('click', async () => {
                const n = +btn.dataset.next;
                const from = currentStep();
                if (!validateStep(from)) return;

                if (from === 1) {
                    busy(btn, 'Checking email…');
                    const free = await emailIsFree();
                    busy(btn, null);
                    if (free && free.signedIn) {
                        emailSignedIn.textContent = free.signedIn;
                        emailSignedIn.classList.remove('d-none');
                        return;
                    }
                    if (!free) {
                        emailTaken.classList.remove('d-none');
                        flag(emailInput, true);
                        emailInput.focus();
                        return;
                    }
                }
                if (from === 2 && !donorStepOk()) return;
                if (from === 3) {
                    if (!passwordMeetsRules(passwordInput.value)) { flag(passwordInput, true); passwordInput.focus(); return; }
                    if (passwordInput.value !== confirmInput.value) { showMatch(); flag(confirmInput, true); confirmInput.focus(); return; }
                }

                maxReached = Math.max(maxReached, n);
                showStep(n);
            }));
            form.querySelectorAll('[data-back]').forEach((btn) => btn.addEventListener('click', () => showStep(+btn.dataset.back)));
            document.querySelectorAll('.wz-edit[data-goto]').forEach((btn) => btn.addEventListener('click', () => showStep(+btn.dataset.goto)));
            function goFromSide(item) {
                const target = +item.dataset.goto;
                if (target <= maxReached) showStep(target);
            }
            sideItems.forEach((item) => {
                item.addEventListener('click', () => goFromSide(item));
                item.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); goFromSide(item); }
                });
            });

            // ---------- Submit ----------
            const terms = document.getElementById('terms');
            const termsError = document.getElementById('termsError');
            terms.addEventListener('change', () => { termsError.hidden = terms.checked; });
            form.addEventListener('submit', (event) => {
                if (!terms.checked) {
                    event.preventDefault();
                    termsError.hidden = false;
                    terms.focus();
                    return;
                }
                const first = document.getElementById('first_name').value.trim();
                const last = document.getElementById('last_name').value.trim();
                document.getElementById('name').value = `${first} ${last}`.trim();
                busy(document.getElementById('createAccount'), 'Creating your account…');
            });
            window.addEventListener('pageshow', () => busy(document.getElementById('createAccount'), null));

            // ---------- Show / hide password ----------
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

            // ---------- Review ----------
            function buildReview() {
                const first = document.getElementById('first_name').value.trim();
                const last = document.getElementById('last_name').value.trim();
                document.getElementById('rvName').textContent = `${first} ${last}`.trim() || '—';
                document.getElementById('rvEmail').textContent = emailInput.value || '—';
                document.getElementById('rvPhone').textContent = phone.value || 'Not given';
                document.getElementById('rvCity').textContent = document.getElementById('city').value || '—';

                const file = doc.files[0];
                // The server keeps the blood type only with a donor card, so the review says the same.
                document.getElementById('rvDocument').textContent = file ? file.name : 'None, registering to request blood only';
                document.getElementById('rvBloodType').textContent = file ? chosenType() : 'Not saved (no donor card)';
            }

            // After a failed submit the form opens on the step that has the problem.
            const errorStep = @json($errorStep);
            if (@json($errors->any())) maxReached = STEP_COUNT;
            showStep(errorStep, { focus: @json($errors->any()) });
        })();
    </script>
    @endpush
</x-guest-layout>
