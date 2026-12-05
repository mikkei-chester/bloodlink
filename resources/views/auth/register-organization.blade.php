<x-guest-layout>
    @php
        // A browser never keeps a chosen file across a page load, and this one is required.
        $reattach = $errors->any();
        $types = [
            'hospital' => ['Hospital', 'hospital'],
            'blood_bank' => ['Blood bank', 'drop'],
            'ngo' => ['NGO / charity', 'hand-heart'],
            'other' => ['Other', 'buildings'],
        ];
        // "Same as the organization's contact" starts ticked unless the facility details were typed in differently.
        $sameContact = ! old('facility_contact') && ! old('facility_person')
            || (old('facility_contact') === old('phone') && old('facility_person') === old('representative'));
    @endphp

    @push('head')
        <link rel="stylesheet" href="{{ asset('css/landingPage.css') }}">
        <link rel="stylesheet" href="{{ asset('vendor/leaflet-1.9.4/leaflet.css') }}">
    @endpush

    <div class="auth-shell signup-page org-signup">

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
                <h1 id="registerBrandHeadline">Give a little.<br>Connect more care.</h1>
                <p id="registerBrandSubtext">Create your organization profile and help patients reach trusted blood resources faster.</p>
            </div>

            <div class="wz-stepper">
                @foreach ([1 => ['Organization', 'Name, type, contact and storage'], 2 => ['Location and document', 'Map pin, city and proof of status'], 3 => ['Account', 'The login you will manage it with'], 4 => ['Review', 'Check and send for verification']] as $n => [$stepTitle, $stepSub])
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
                <h2 class="fw-bold mb-1" id="wzStepTitle" tabindex="-1">Organization</h2>
                <p class="auth-subtitle mb-3" id="wzStepSub">Tell us who you are and how people can reach you.</p>

                <div class="wz-progress" role="progressbar" aria-label="Registration progress" aria-valuemin="1" aria-valuemax="4" aria-valuenow="1"><div id="wzProgressBar"></div></div>

                @if ($errors->any())
                    <div class="reg-alert" role="alert">
                        <i class="ph-fill ph-warning-circle" aria-hidden="true"></i>
                        <span>Please check the {{ $errors->count() === 1 ? 'field' : 'fields' }} marked below.</span>
                    </div>
                @endif

                <form id="orgForm" method="POST" action="{{ route('auth.registerOrganization') }}" enctype="multipart/form-data" novalidate>
                    @csrf

                    <!-- STEP 1: ORGANIZATION -->
                    <div class="wz-step" data-step="1">
                        <div class="mb-3 auth-field">
                            <label for="org_name" class="form-label">Organization name <span class="reg-req" aria-hidden="true">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="org_name" name="name" value="{{ old('name') }}" placeholder="e.g. Davao Regional Medical Center" required autofocus autocomplete="organization">
                            <x-input-error :messages="$errors->get('name')" class="mt-2" role="alert" />
                        </div>

                        <fieldset class="mb-3 auth-field">
                            <legend class="form-label">Organization type <span class="reg-req" aria-hidden="true">*</span></legend>
                            <div class="org-choices org-choices--4 @error('type') is-invalid @enderror">
                                @foreach ($types as $value => [$label, $icon])
                                    <label class="org-choice">
                                        <input type="radio" name="type" value="{{ $value }}" @checked(old('type') === $value) @if ($loop->first) required @endif>
                                        <span><i class="ph ph-{{ $icon }}" aria-hidden="true"></i><strong>{{ $label }}</strong></span>
                                    </label>
                                @endforeach
                            </div>
                            <x-input-error :messages="$errors->get('type')" class="mt-2" role="alert" />
                        </fieldset>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6 auth-field">
                                <label for="phone" class="form-label">Contact number <span class="reg-req" aria-hidden="true">*</span></label>
                                <div class="input-icon-group">
                                    <i class="ph ph-phone input-ph" aria-hidden="true"></i>
                                    <input type="tel" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone') }}" placeholder="0917 123 4567 or (084) 123 4567" required inputmode="tel" autocomplete="tel">
                                </div>
                                <x-input-error :messages="$errors->get('phone')" class="mt-2" role="alert" />
                            </div>
                            <div class="col-md-6 auth-field">
                                <label for="representative" class="form-label">Representative <span class="reg-req" aria-hidden="true">*</span></label>
                                <input id="representative" type="text" class="form-control @error('representative') is-invalid @enderror" name="representative" value="{{ old('representative') }}" placeholder="Full name" required autocomplete="name">
                                <x-input-error :messages="$errors->get('representative')" class="mt-2" role="alert" />
                            </div>
                            <div class="col-md-6 auth-field">
                                <label for="position" class="form-label">Position or role <span class="reg-req" aria-hidden="true">*</span></label>
                                <input type="text" class="form-control @error('position') is-invalid @enderror" id="position" name="position" value="{{ old('position') }}" placeholder="e.g. Blood bank head" required autocomplete="organization-title">
                                <x-input-error :messages="$errors->get('position')" class="mt-2" role="alert" />
                            </div>
                        </div>

                        <div class="mb-3 auth-field">
                            <label for="description" class="form-label">About your organization <span class="reg-optional">(optional)</span></label>
                            <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="3" maxlength="2000" placeholder="Services, capacity, and the community you serve">{{ old('description') }}</textarea>
                            <x-input-error :messages="$errors->get('description')" class="mt-2" role="alert" />
                        </div>

                        <fieldset class="mb-3 auth-field">
                            <legend class="form-label">Do you store blood yourselves? <span class="reg-req" aria-hidden="true">*</span></legend>
                            <div class="org-choices @error('has_blood_storage') is-invalid @enderror">
                                <label class="org-choice org-choice--text">
                                    <input type="radio" name="has_blood_storage" value="yes" @checked(old('has_blood_storage') === 'yes') required>
                                    <span><strong>Yes, we do</strong><small>We'll ask for the storage facility's details in the next step.</small></span>
                                </label>
                                <label class="org-choice org-choice--text">
                                    <input type="radio" name="has_blood_storage" value="no" @checked(old('has_blood_storage') === 'no')>
                                    <span><strong>No, not yet</strong><small>No facility details needed.</small></span>
                                </label>
                            </div>
                            <x-input-error :messages="$errors->get('has_blood_storage')" class="mt-2" role="alert" />
                        </fieldset>

                        <div class="wz-nav">
                            <button type="button" class="btn btn-brand auth-submit ms-auto" data-next="2">Next: location <i class="ph ph-arrow-right" aria-hidden="true"></i></button>
                        </div>
                    </div>

                    <!-- STEP 2: LOCATION, STORAGE FACILITY, DOCUMENT -->
                    <div class="wz-step d-none" data-step="2">
                        @if ($reattach)
                            <div class="reg-alert reg-alert--soft mb-3" role="note">
                                <i class="ph ph-paperclip" aria-hidden="true"></i>
                                <span>Please attach your verification document again. For your safety, browsers don't keep a chosen file when the page reloads.</span>
                            </div>
                        @endif

                        <section class="org-section auth-field" aria-labelledby="locationMapHeading">
                            <h3 class="org-section-title" id="locationMapHeading">Location pin <span class="reg-req" aria-hidden="true">*</span></h3>
                            <p class="reg-hint mt-0 mb-2">So members can see how far you are and blood banks nearby can be suggested.</p>
                            <div class="org-pin @error('latitude') is-invalid @enderror" aria-live="polite">
                                <span class="org-pin-icon" aria-hidden="true"><i class="ph ph-map-pin"></i></span>
                                <span class="org-pin-copy">
                                    <strong id="selectedLocationTitle">No pin yet</strong>
                                    <span id="selectedLocationCoordinates">Choose a point on the map.</span>
                                </span>
                                <button type="button" class="btn auth-back" id="openLocationPicker" aria-haspopup="dialog" aria-controls="locationPickerModal" aria-expanded="false">
                                    <i class="ph ph-map-trifold" aria-hidden="true"></i> <span id="locationPickerButtonText">Choose pin</span>
                                </button>
                            </div>
                            <p class="reg-hint" id="locationSelectionHint">Required. Select "Use this location" in the map to save your pin.</p>
                            <div class="wz-coordinate-fallback d-none" id="coordinateFallback">
                                <p class="reg-hint mb-2">Map unavailable? Enter the coordinates directly.</p>
                                <div class="row g-2">
                                    <div class="col-6"><label class="visually-hidden" for="latitudeFallback">Latitude</label><input class="form-control" id="latitudeFallback" inputmode="decimal" placeholder="Latitude"></div>
                                    <div class="col-6"><label class="visually-hidden" for="longitudeFallback">Longitude</label><input class="form-control" id="longitudeFallback" inputmode="decimal" placeholder="Longitude"></div>
                                </div>
                            </div>
                            <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude') }}">
                            <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude') }}">
                            <x-input-error :messages="array_merge($errors->get('latitude'), $errors->get('longitude'))" class="mt-2" role="alert" />
                        </section>

                        <div class="mb-3 auth-field">
                            <label for="city" class="form-label">City or municipality <span class="reg-req" aria-hidden="true">*</span></label>
                            <div class="input-icon-group">
                                <i class="ph ph-buildings input-ph" aria-hidden="true"></i>
                                <input type="text" class="form-control @error('city') is-invalid @enderror" id="city" name="city" value="{{ old('city') }}" placeholder="e.g. Tagum City" required autocomplete="address-level2" list="ph-places" aria-describedby="cityHint">
                            </div>
                            @include('partials.place-options')
                            <div class="reg-hint" id="cityHint">Type a few letters, then pick the city or town from the list.</div>
                            <x-input-error :messages="$errors->get('city')" class="mt-2" role="alert" />
                        </div>

                        <section class="org-section d-none" id="storageDetails" aria-labelledby="facilityDetailsHeading">
                            <h3 class="org-section-title" id="facilityDetailsHeading">Storage facility</h3>
                            <p class="reg-hint mt-0 mb-3">Because you store blood yourselves.</p>
                            <div class="row g-3">
                                <div class="col-md-6 auth-field">
                                    <label for="facility_name" class="form-label">Facility name <span class="reg-req" aria-hidden="true">*</span></label>
                                    <input type="text" class="form-control @error('facility_name') is-invalid @enderror" id="facility_name" name="facility_name" value="{{ old('facility_name') }}" placeholder="e.g. Blood bank, 2nd floor">
                                    <x-input-error :messages="$errors->get('facility_name')" class="mt-2" role="alert" />
                                </div>
                                <div class="col-md-6 auth-field">
                                    <label for="facility_type" class="form-label">Facility type <span class="reg-req" aria-hidden="true">*</span></label>
                                    <input type="text" class="form-control @error('facility_type') is-invalid @enderror" id="facility_type" name="facility_type" value="{{ old('facility_type') }}" placeholder="e.g. Blood bank, blood station">
                                    <x-input-error :messages="$errors->get('facility_type')" class="mt-2" role="alert" />
                                </div>
                                <div class="col-12 auth-field">
                                    <label for="facility_address" class="form-label">Facility address <span class="reg-req" aria-hidden="true">*</span></label>
                                    <input type="text" class="form-control @error('facility_address') is-invalid @enderror" id="facility_address" name="facility_address" value="{{ old('facility_address') }}" placeholder="Street, barangay, city">
                                    <x-input-error :messages="$errors->get('facility_address')" class="mt-2" role="alert" />
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="sameContact" @checked($sameContact)>
                                        <label class="form-check-label" for="sameContact">Same contact as the organization (<span id="sameContactPreview">number and representative from step 1</span>)</label>
                                    </div>
                                </div>
                                <div class="col-md-6 auth-field">
                                    <label for="facility_contact" class="form-label">Facility contact number <span class="reg-req" aria-hidden="true">*</span></label>
                                    <input type="tel" class="form-control @error('facility_contact') is-invalid @enderror" id="facility_contact" name="facility_contact" value="{{ old('facility_contact') }}" placeholder="0917 123 4567" inputmode="tel">
                                    <x-input-error :messages="$errors->get('facility_contact')" class="mt-2" role="alert" />
                                </div>
                                <div class="col-md-6 auth-field">
                                    <label for="facility_person" class="form-label">Facility contact person <span class="reg-req" aria-hidden="true">*</span></label>
                                    <input type="text" class="form-control @error('facility_person') is-invalid @enderror" id="facility_person" name="facility_person" value="{{ old('facility_person') }}" placeholder="Full name">
                                    <x-input-error :messages="$errors->get('facility_person')" class="mt-2" role="alert" />
                                </div>
                            </div>
                        </section>

                        <section class="org-section auth-field" aria-labelledby="verificationHeading">
                            <h3 class="org-section-title" id="verificationHeading">Verification document <span class="reg-req" aria-hidden="true">*</span></h3>
                            <p class="reg-hint mt-0 mb-2">Proof of registration, accreditation or official status. Only BloodLink administrators see it.</p>
                            <label class="rf-file reg-file @error('verification_document') is-invalid @enderror" id="docDrop">
                                <input type="file" id="verification_document" name="verification_document" accept=".pdf,.jpg,.jpeg,.png" required>
                                <i class="ph ph-upload-simple reg-file-icon" aria-hidden="true"></i>
                                <div class="rf-file-name" id="docName">Choose a PDF or photo of the document</div>
                                <div class="rf-file-hint">PDF, JPG or PNG, up to 5 MB</div>
                            </label>
                            <button type="button" class="auth-link auth-link--button reg-remove" id="docRemove" hidden><i class="ph ph-x" aria-hidden="true"></i> Remove file</button>
                            <x-input-error :messages="$errors->get('verification_document')" class="mt-2" role="alert" />
                        </section>

                        <div class="wz-nav">
                            <button type="button" class="btn auth-back" data-back="1"><i class="ph ph-arrow-left" aria-hidden="true"></i> Back</button>
                            <button type="button" class="btn btn-brand auth-submit ms-auto" data-next="3">Next: account <i class="ph ph-arrow-right" aria-hidden="true"></i></button>
                        </div>
                    </div>

                    <!-- STEP 3: ACCOUNT -->
                    <div class="wz-step d-none" data-step="3">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6 auth-field">
                                <label for="account_name" class="form-label">Your name <span class="reg-req" aria-hidden="true">*</span></label>
                                <input type="text" class="form-control @error('account_name') is-invalid @enderror" id="account_name" name="account_name" value="{{ old('account_name') }}" placeholder="Full name" required autocomplete="name">
                                <x-input-error :messages="$errors->get('account_name')" class="mt-2" role="alert" />
                            </div>
                            <div class="col-md-6 auth-field">
                                <label for="account_email" class="form-label">Work email <span class="reg-req" aria-hidden="true">*</span></label>
                                <div class="input-icon-group">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                                    <input type="email" class="form-control @error('account_email') is-invalid @enderror" id="account_email" name="account_email" value="{{ old('account_email') }}" placeholder="name@hospital.ph" required autocomplete="email" inputmode="email">
                                </div>
                                <x-input-error :messages="$errors->get('account_email')" class="mt-2" role="alert" />
                                <div id="emailTaken" class="text-danger mt-2 d-none" role="alert">
                                    This email already has a BloodLink account. If it is yours,
                                    <a href="{{ route('login', ['portal' => 'organization']) }}" class="auth-link">log in</a>, or use another email for the organization.
                                </div>
                            </div>
                        </div>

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
                            {{-- The same three rules the server checks (Password::defaults()). --}}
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

                        <div class="auth-note mb-0">
                            <i class="ph ph-shield-check" aria-hidden="true"></i>
                            <span>Passwords are stored encrypted, and your documents are only visible to BloodLink administrators.</span>
                        </div>

                        <div class="wz-nav">
                            <button type="button" class="btn auth-back" data-back="2"><i class="ph ph-arrow-left" aria-hidden="true"></i> Back</button>
                            <button type="button" class="btn btn-brand auth-submit ms-auto" data-next="4">
                                <span class="auth-submit__spinner" aria-hidden="true"></span>
                                <span class="auth-submit__label">Next: review</span> <i class="ph ph-arrow-right" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <!-- STEP 4: REVIEW -->
                    <div class="wz-step d-none" data-step="4">
                        <div class="org-review">
                            <section class="wz-review-card" aria-labelledby="reviewProfileHeading">
                                <div class="wz-review-head"><h3 class="reg-review-title" id="reviewProfileHeading">Organization</h3><button type="button" class="wz-edit" data-goto="1">Edit</button></div>
                                <div class="wz-review-row"><span class="k">Name</span><span class="v" data-review="name">—</span></div>
                                <div class="wz-review-row"><span class="k">Type</span><span class="v" data-review="type">—</span></div>
                                <div class="wz-review-row"><span class="k">Contact</span><span class="v" data-review="phone">—</span></div>
                                <div class="wz-review-row"><span class="k">Representative</span><span class="v" data-review="representative">—</span></div>
                            </section>

                            <section class="wz-review-card" aria-labelledby="reviewAccountHeading">
                                <div class="wz-review-head"><h3 class="reg-review-title" id="reviewAccountHeading">Account</h3><button type="button" class="wz-edit" data-goto="3">Edit</button></div>
                                <div class="wz-review-row"><span class="k">Name</span><span class="v" data-review="account_name">—</span></div>
                                <div class="wz-review-row"><span class="k">Email</span><span class="v" data-review="account_email">—</span></div>
                                <div class="wz-review-row"><span class="k">Password</span><span class="v" aria-label="Password entered">••••••••</span></div>
                            </section>

                            <section class="wz-review-card org-review-wide" aria-labelledby="reviewLocationHeading">
                                <div class="wz-review-head"><h3 class="reg-review-title" id="reviewLocationHeading">Location and document</h3><button type="button" class="wz-edit" data-goto="2">Edit</button></div>
                                <div class="wz-review-row"><span class="k">City</span><span class="v" data-review="city">—</span></div>
                                <div class="wz-review-row"><span class="k">Map pin</span><span class="v" id="rvCoordinates">—</span></div>
                                <div class="wz-review-row"><span class="k">Stores blood</span><span class="v" id="rvStorage">—</span></div>
                                <div class="wz-review-row d-none" id="rvFacilityDetailsRow"><span class="k">Facility</span><span class="v" id="rvFacilityDetails">—</span></div>
                                <div class="wz-review-row"><span class="k">Document</span><span class="v" data-review="verification_document">—</span></div>
                            </section>
                        </div>

                        <div class="org-next" role="note">
                            <h3 class="reg-review-title"><i class="ph ph-info" aria-hidden="true"></i> What happens next</h3>
                            <ol>
                                <li>A BloodLink administrator checks your document.</li>
                                <li>Until then, logging in shows your application page and where it stands.</li>
                                <li>We'll email you when it's reviewed. If something is missing, the reviewer's note tells you what to send again.</li>
                            </ol>
                        </div>

                        <div class="form-check mb-1 auth-field">
                            <input id="terms" name="terms" value="1" type="checkbox" class="form-check-input @error('terms') is-invalid @enderror" required @checked(old('terms'))>
                            <label for="terms" class="form-check-label">
                                I agree to the <a href="{{ route('terms') }}" target="_blank" rel="noopener" class="auth-link">Terms of Service</a> and <a href="{{ route('privacy') }}" target="_blank" rel="noopener" class="auth-link">Privacy Policy</a>.
                            </label>
                        </div>
                        <x-input-error :messages="$errors->get('terms')" class="mt-1" role="alert" />

                        <div class="wz-nav">
                            <button type="button" class="btn auth-back" data-back="3"><i class="ph ph-arrow-left" aria-hidden="true"></i> Back</button>
                            <button type="submit" class="btn btn-brand auth-submit ms-auto" id="submitRegistration">
                                <span class="auth-submit__spinner" aria-hidden="true"></span>
                                <span class="auth-submit__label">Send for verification</span>
                            </button>
                        </div>
                    </div>

                </form>

                <p class="auth-foot mt-4">
                    Already registered? <a href="{{ route('login', ['portal' => 'organization']) }}" class="auth-link">Log in to your organization</a>
                </p>
            </div>
        </div>
    </div>

    <div class="wz-location-modal" id="locationPickerModal" aria-hidden="true" hidden>
        <div class="wz-location-modal__backdrop" data-close-location-picker></div>
        <section class="wz-location-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="locationPickerTitle" tabindex="-1">
            <header class="wz-location-modal__header">
                <div>
                    <h2 id="locationPickerTitle">Pin your organization</h2>
                    <p>Search for an address, then fine-tune the pin on the map.</p>
                </div>
                <button type="button" class="wz-location-modal__close" data-close-location-picker aria-label="Close the map">
                    <i class="ph ph-x" aria-hidden="true"></i>
                </button>
            </header>
            <div class="wz-location-modal__body">
                <div class="wz-map-search-row">
                    <label class="visually-hidden" for="placeSearch">Search for an address or place</label>
                    <div class="input-icon-group flex-grow-1">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                        <input type="search" class="form-control" id="placeSearch" placeholder="Search an address or place">
                    </div>
                    <button type="button" class="btn btn-outline-secondary fw-bold px-3 rounded-3" id="searchPlace" aria-label="Search for address">Search</button>
                </div>
                <div class="wz-map wz-map--picker" id="wzMap" tabindex="0" aria-label="Interactive map. Click to place a pin or drag the marker to adjust it." aria-describedby="pinHint"></div>
                <p class="wz-map-selection-summary" id="wzMapSelectionSummary">No pin selected yet.</p>
                <p class="wz-hint" id="pinHint" role="status" aria-live="polite">Search above or click the map to place a pin. Drag the marker to fine-tune it.</p>
            </div>
            <footer class="wz-location-modal__footer">
                <span>Your pin is saved after you confirm it.</span>
                <div>
                    <button type="button" class="btn btn-outline-secondary fw-bold rounded-3" data-close-location-picker>Cancel</button>
                    <button type="button" class="btn btn-brand fw-bold rounded-3" id="useLocation" disabled>Use this location</button>
                </div>
            </footer>
        </section>
    </div>

    @push('scripts')
    <script src="{{ asset('vendor/leaflet-1.9.4/leaflet.js') }}"></script>
    <script nonce="{{ Vite::cspNonce() }}">
        (function () {
            const form = document.getElementById('orgForm');
            const steps = [...form.querySelectorAll('.wz-step')];
            const sideItems = [...document.querySelectorAll('.wz-side-item')];
            const chip = document.getElementById('wzStepChip');
            const title = document.getElementById('wzStepTitle');
            const sub = document.getElementById('wzStepSub');
            const bar = document.getElementById('wzProgressBar');
            const STEP_COUNT = 4;
            const still = matchMedia('(prefers-reduced-motion: reduce)').matches;

            const META = {
                1: ['Organization', 'Tell us who you are and how people can reach you.'],
                2: ['Location and document', 'Pin where you are, and attach proof of your official status.'],
                3: ['Account', 'The login you will manage your organization with.'],
                4: ['Review', 'Check your details, then send them for verification.'],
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
            const DEFAULT_LOCATION = [7.4478, 125.8078]; // Tagum City, Davao del Norte
            let leafletMap = null;
            let locationMarker = null;
            let pendingLocation = null;
            let committedLocationLabel = '';
            let previousFocus = null;
            let lastGeocodeAt = 0;
            let geocodeInFlight = false;
            let emailChecked = '';

            /* ------------------------------------------------------------------
               Messages under the field, the same way the server shows them
               ------------------------------------------------------------------ */
            function fieldBox(el) {
                return el.closest('.auth-field') || el.parentElement;
            }
            function setFieldError(el, message) {
                const box = fieldBox(el);
                let note = box.querySelector(':scope > .field-msg');
                if (message) {
                    if (!note) {
                        note = document.createElement('p');
                        note.className = 'field-msg text-danger mt-2 mb-0';
                        note.setAttribute('role', 'alert');
                        box.appendChild(note);
                    }
                    note.textContent = message;
                    if (el.type === 'radio') box.querySelector('.org-choices')?.classList.add('is-invalid');
                    else if (el.type === 'file') el.closest('.rf-file').classList.add('is-invalid');
                    else el.classList.add('is-invalid');
                    box.classList.remove('has-error');
                    void box.offsetWidth;
                    box.classList.add('has-error');
                } else {
                    note?.remove();
                    if (el.type === 'radio') box.querySelector('.org-choices')?.classList.remove('is-invalid');
                    else if (el.type === 'file') el.closest('.rf-file')?.classList.remove('is-invalid');
                    else el.classList.remove('is-invalid');
                }
            }
            function messageFor(el) {
                if (el.validity.valueMissing) {
                    if (el.type === 'radio') return 'Choose one.';
                    if (el.type === 'file') return 'Attach the verification document.';
                    return 'Fill this in.';
                }
                if (el.validity.typeMismatch && el.type === 'email') return 'Enter an email address like name@hospital.ph.';
                return el.validationMessage;
            }
            form.addEventListener('input', (e) => { if (e.target.matches('input, textarea, select')) setFieldError(e.target, ''); });
            form.addEventListener('change', (e) => { if (e.target.matches('input[type=radio], input[type=file]')) setFieldError(e.target, ''); });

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
                if (n === 3 && !passwordMeetsRules(password.value)) return 'rules';
                if (n === 3 && password.value !== confirmField.value) return 'mismatch';
                return null;
            }

            // Silent check (no UI). Disabled and read-only fields are skipped by checkValidity().
            function stepIsValid(n) {
                return fieldsOf(n).every(el => el.checkValidity()) && !extraProblem(n);
            }

            // First incomplete step among 1..upTo, or 0 when all of them are complete.
            function firstInvalidStep(upTo) {
                for (let n = 1; n <= upTo; n++) if (!stepIsValid(n)) return n;
                return 0;
            }

            const currentStep = () => +steps.find(s => !s.classList.contains('d-none')).dataset.step;

            // Validates a step and shows each problem under its field.
            function validateStep(n) {
                const invalid = fieldsOf(n).filter(el => !el.checkValidity());
                const shown = new Set();
                invalid.forEach(el => {
                    const key = el.type === 'radio' ? el.name : el;
                    if (shown.has(key)) return;
                    shown.add(key);
                    setFieldError(el, messageFor(el));
                });
                if (invalid.length) { invalid[0].focus(); return false; }
                const problem = extraProblem(n);
                if (problem === 'pin') {
                    document.querySelector('.org-pin').classList.add('is-invalid');
                    locationSelectionHint.textContent = 'Choose a map location (or enter coordinates) before continuing.';
                    locationSelectionHint.classList.add('text-danger');
                    const fallback = document.getElementById('coordinateFallback');
                    if (!fallback.classList.contains('d-none')) fallback.querySelector('input').focus();
                    else openLocationPickerButton.focus();
                    return false;
                }
                if (problem === 'rules') { setFieldError(password, 'The password needs all three things listed below it.'); password.focus(); return false; }
                if (problem === 'mismatch') { showMatch(); confirmField.classList.add('is-invalid'); confirmField.focus(); return false; }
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

            function showStep(n, { focus = true } = {}) {
                steps.forEach(s => s.classList.toggle('d-none', +s.dataset.step !== n));
                chip.textContent = `Step ${n} of ${STEP_COUNT}`;
                title.textContent = META[n][0];
                sub.textContent = META[n][1];
                bar.style.width = (n / STEP_COUNT * 100) + '%';
                bar.parentElement.setAttribute('aria-valuenow', String(n));
                if (n === STEP_COUNT) buildReview();
                syncLocationSummary();
                updateSidebar();
                if (focus) {
                    window.scrollTo({ top: 0, behavior: still ? 'auto' : 'smooth' });
                    title.focus({ preventScroll: true });
                }
            }

            // Busy state for a button while the page waits (email check, sending the registration)
            function busy(button, label) {
                const text = button.querySelector('.auth-submit__label');
                if (!text) return;
                if (label) {
                    button.dataset.idle = text.textContent;
                    text.textContent = label;
                    button.classList.add('is-loading');
                    button.disabled = true;
                } else if (button.dataset.idle) {
                    text.textContent = button.dataset.idle;
                    button.classList.remove('is-loading');
                    button.disabled = false;
                }
            }

            // Step 3 asks the server whether the account email is free before moving on.
            const emailInput = document.getElementById('account_email');
            const emailTaken = document.getElementById('emailTaken');
            emailInput.addEventListener('input', () => { emailTaken.classList.add('d-none'); emailChecked = ''; });
            async function emailIsFree() {
                try {
                    const res = await fetch(@json(route('register.check-email')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                        },
                        body: JSON.stringify({ email: emailInput.value.trim() }),
                    });
                    if (!res.ok) return true; // could not ask; the final submit still checks
                    return (await res.json()).available;
                } catch (e) {
                    return true;
                }
            }

            // Going back is always allowed. Going forward requires every step before the target to be complete;
            // otherwise the user is kept on (or sent back to) the first incomplete step and told what is missing.
            async function requestStep(target, button) {
                const cur = currentStep();
                if (target <= cur) { showStep(target); return; }
                const bad = firstInvalidStep(target - 1);
                if (bad) {
                    if (bad !== cur) showStep(bad);
                    validateStep(bad);
                    return;
                }
                if (cur === 3 && emailChecked !== emailInput.value.trim()) {
                    const btn = button || form.querySelector('.wz-step[data-step="3"] [data-next]');
                    busy(btn, 'Checking email…');
                    const free = await emailIsFree();
                    busy(btn, null);
                    if (!free) {
                        emailTaken.classList.remove('d-none');
                        emailInput.classList.add('is-invalid');
                        emailInput.focus();
                        return;
                    }
                    emailChecked = emailInput.value.trim();
                }
                showStep(target);
            }

            form.querySelectorAll('[data-next]').forEach(btn => btn.addEventListener('click', () => requestStep(+btn.dataset.next, btn)));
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
            const submitButton = document.getElementById('submitRegistration');
            form.addEventListener('submit', e => {
                const bad = firstInvalidStep(STEP_COUNT);
                if (bad) {
                    e.preventDefault();
                    showStep(bad);
                    validateStep(bad);
                    return;
                }
                busy(submitButton, doc.files[0] ? 'Sending your registration and document…' : 'Sending your registration…');
            });
            window.addEventListener('pageshow', () => busy(submitButton, null));

            // Keep the stepper's locked/done state in sync while the user types.
            form.addEventListener('input', updateSidebar);
            form.addEventListener('change', updateSidebar);

            /* ------------------------------------------------------------------
               Step 1 -> Step 2: storage facility fields
               ------------------------------------------------------------------ */
            const storageDetails = document.getElementById('storageDetails');
            const storageInputs = [...storageDetails.querySelectorAll('input.form-control')];
            function syncStorage() {
                const choice = form.querySelector('input[name="has_blood_storage"]:checked');
                const hasStorage = !!choice && choice.value === 'yes';
                storageDetails.classList.toggle('d-none', !hasStorage);
                storageInputs.forEach(field => {
                    field.required = hasStorage;
                    field.disabled = !hasStorage;
                    if (!hasStorage) field.value = '';
                });
                syncSameContact();
                updateSidebar();
            }
            form.querySelectorAll('input[name="has_blood_storage"]').forEach(radio => radio.addEventListener('change', syncStorage));

            // The facility's contact is usually the organization's own: copy it until they untick the box.
            const sameContact = document.getElementById('sameContact');
            const sameContactPreview = document.getElementById('sameContactPreview');
            const facilityContact = document.getElementById('facility_contact');
            const facilityPerson = document.getElementById('facility_person');
            function syncSameContact() {
                const on = sameContact.checked && !facilityContact.disabled;
                const phoneValue = form.elements.phone.value.trim();
                const repValue = form.elements.representative.value.trim();
                sameContactPreview.textContent = phoneValue || repValue ? [phoneValue, repValue].filter(Boolean).join(', ') : 'number and representative from step 1';
                [[facilityContact, phoneValue], [facilityPerson, repValue]].forEach(([field, value]) => {
                    field.readOnly = on;
                    if (on) { field.value = value; setFieldError(field, ''); }
                });
            }
            sameContact.addEventListener('change', () => {
                if (!sameContact.checked) { facilityContact.value = ''; facilityPerson.value = ''; }
                syncSameContact();
                if (!sameContact.checked) facilityContact.focus();
            });
            form.elements.phone.addEventListener('input', syncSameContact);
            form.elements.representative.addEventListener('input', syncSameContact);

            // Prefill the account name from the representative until the user edits it
            const rep = form.elements.representative;
            const accountName = form.elements.account_name;
            rep.addEventListener('input', () => { if (!accountName.dataset.edited) accountName.value = rep.value; });
            accountName.addEventListener('input', () => { accountName.dataset.edited = 'true'; });

            /* ------------------------------------------------------------------
               Verification document
               ------------------------------------------------------------------ */
            const doc = document.getElementById('verification_document');
            const docDrop = document.getElementById('docDrop');
            const docName = document.getElementById('docName');
            const docRemove = document.getElementById('docRemove');
            const docDefault = docName.textContent;
            const MAX_DOC_BYTES = 5 * 1024 * 1024;
            const DOC_TYPES = /\.(pdf|jpe?g|png)$/i;
            function showDoc() {
                const file = doc.files[0];
                let problem = '';
                if (file && file.size > MAX_DOC_BYTES) problem = 'That file is larger than 5 MB. Choose a smaller PDF or photo.';
                else if (file && !DOC_TYPES.test(file.name)) problem = 'Choose a PDF, JPG or PNG file.';
                doc.setCustomValidity(problem);
                setFieldError(doc, problem);
                docDrop.classList.toggle('has-file', !!file && !problem);
                docName.textContent = file ? file.name : docDefault;
                docRemove.hidden = !file;
            }
            doc.addEventListener('change', showDoc);
            docRemove.addEventListener('click', () => { doc.value = ''; showDoc(); updateSidebar(); });

            /* ------------------------------------------------------------------
               Location summary and the map picker (Leaflet)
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
                const pin = document.querySelector('.org-pin');
                if (!coordinatesAreValid()) {
                    pin.classList.remove('has-pin');
                    selectedLocationTitle.textContent = 'No pin yet';
                    selectedLocationCoordinates.textContent = 'Choose a point on the map.';
                    locationPickerButtonText.textContent = 'Choose pin';
                    return;
                }
                const point = { lat: Number(latitude.value), lng: Number(longitude.value) };
                pin.classList.add('has-pin');
                pin.classList.remove('is-invalid');
                selectedLocationTitle.textContent = 'Pin saved';
                selectedLocationCoordinates.textContent = committedLocationLabel || formattedCoordinates(point);
                locationSelectionHint.textContent = 'You can change it at any time.';
                locationSelectionHint.classList.remove('text-danger');
                locationPickerButtonText.textContent = 'Change pin';
            }

            function syncCoordinates(latlng, label = '') {
                const point = pointFrom(latlng);
                if (!point) return false;
                latitude.value = point.lat.toFixed(7);
                longitude.value = point.lng.toFixed(7);
                document.getElementById('latitudeFallback').value = latitude.value;
                document.getElementById('longitudeFallback').value = longitude.value;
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
                    ? 'Place found. Select "Use this location" to save the pin, or drag the marker to refine it.'
                    : 'Pin ready. Select "Use this location" to save it, or drag the marker to refine it.';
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
                pinHint.textContent = 'Your saved pin is shown. Drag it to adjust, then select "Use this location".';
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
                searchPlaceButton.textContent = 'Searching…';
                // Nominatim allows about one search a second.
                const waitMs = 1100 - (Date.now() - lastGeocodeAt);
                if (waitMs > 0) await new Promise(resolve => window.setTimeout(resolve, waitMs));
                lastGeocodeAt = Date.now();
                pinHint.textContent = 'Searching OpenStreetMap for that address…';
                pinHint.classList.remove('is-error');
                try {
                    const url = new URL('https://nominatim.openstreetmap.org/search');
                    url.search = new URLSearchParams({ format: 'jsonv2', limit: '1', countrycodes: 'ph', q: query });
                    const response = await fetch(url, { headers: { Accept: 'application/json' } });
                    if (!response.ok) throw new Error('The map search service is unavailable right now.');
                    const results = await response.json();
                    if (!results.length) {
                        pinHint.textContent = 'No matching place found. Try adding the city or barangay.';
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
                    searchPlaceButton.textContent = 'Search';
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
               Password: show/hide, the three rules, match (as on member sign-up)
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
                    if (pass !== li.classList.contains('is-met')) {
                        li.classList.toggle('is-met', pass);
                        li.querySelector('i').className = pass ? 'ph-fill ph-check-circle' : 'ph ph-circle';
                    }
                    if (pass) met++;
                });
                meter.dataset.score = met;
                return met === 3;
            }
            function showMatch() {
                const a = password.value, b = confirmField.value;
                if (!b) { match.textContent = ''; match.className = 'reg-match'; return; }
                const same = a === b;
                match.textContent = same ? 'Passwords match' : 'Not the same yet';
                match.className = 'reg-match ' + (same ? 'is-ok' : 'is-bad');
                if (same) confirmField.classList.remove('is-invalid');
            }
            password.addEventListener('input', () => { passwordMeetsRules(password.value); showMatch(); });
            confirmField.addEventListener('input', showMatch);

            /* ------------------------------------------------------------------
               Review step
               ------------------------------------------------------------------ */
            function buildReview() {
                document.querySelectorAll('[data-review]').forEach(target => {
                    const field = form.elements[target.dataset.review];
                    if (!field) return;
                    let val;
                    if (field instanceof RadioNodeList) {
                        const checked = [...field].find(r => r.checked);
                        val = checked ? checked.closest('label').querySelector('strong').textContent : '';
                    } else if (field.type === 'file') val = field.files[0] ? field.files[0].name : 'Not attached';
                    else val = field.value;
                    target.textContent = (val && String(val).trim()) || '—';
                });
                document.getElementById('rvCoordinates').textContent = coordinatesAreValid() ? (committedLocationLabel || `${latitude.value}, ${longitude.value}`) : 'Not pinned';
                const storage = form.querySelector('input[name="has_blood_storage"]:checked');
                const hasStorage = !!storage && storage.value === 'yes';
                document.getElementById('rvStorage').textContent = storage ? (hasStorage ? 'Yes, own facility' : 'No') : '—';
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
            passwordMeetsRules(password.value);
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
                showStep(1, { focus: false });
            }
        })();
    </script>
    @endpush
</x-guest-layout>
