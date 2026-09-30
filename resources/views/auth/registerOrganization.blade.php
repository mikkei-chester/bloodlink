<x-guest-layout>
    <link rel="stylesheet" href="{{ asset('css/landingPage.css') }}">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">

    <!-- ===== Wizard-specific styles (scoped so they don't clash with landingPage.css) ===== -->
    <style>
        /* ---------- Left panel stepper ---------- */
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
        .wz-side-sub  { color:rgba(255,255,255,.6); font-size:.78rem; margin:0; }

        /* ---------- Right panel header ---------- */
        .wz-chip { display:inline-flex; align-items:center; gap:.4rem; background:#fbeae8; color:#7a231d; font-size:.75rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; padding:.3rem .8rem; border-radius:99px; margin-bottom:.9rem; }
        .wz-progress { height:6px; background:#f3e4e2; border-radius:99px; overflow:hidden; margin-bottom:1.6rem; }
        .wz-progress > div { height:100%; background:linear-gradient(90deg,#7a231d,#a63a2e); border-radius:99px; transition:width .4s ease; }

        /* ---------- Steps ---------- */
        .wz-step { animation:wzFade .35s ease; }
        @keyframes wzFade { from { opacity:0; transform:translateY(10px); } to { opacity:1; transform:none; } }
        .wz-section-title { font-weight:700; font-size:1.05rem; margin-bottom:1rem; color:#3d2b29; }

        /* ---------- Radio choice cards ---------- */
        .wz-choice { display:flex; gap:.85rem; align-items:flex-start; border:1.5px solid #e9dcda; border-radius:14px; padding:1rem 1.1rem; cursor:pointer; transition:border-color .2s, background .2s, box-shadow .2s; background:#fff; }
        .wz-choice + .wz-choice { margin-top:.75rem; }
        .wz-choice:hover { border-color:#c98a83; background:#fdf7f6; }
        .wz-choice input { margin-top:.25rem; accent-color:#7a231d; flex-shrink:0; }
        .wz-choice strong { display:block; font-size:.95rem; color:#3d2b29; }
        .wz-choice small { color:#8b7f7d; }
        .wz-choice:has(input:checked) { border-color:#7a231d; background:#fdf1ef; box-shadow:0 4px 16px rgba(122,35,29,.08); }

        /* ---------- Callouts ---------- */
        .wz-callout { display:flex; gap:.75rem; border-radius:12px; padding:.9rem 1rem; font-size:.88rem; line-height:1.45; margin-top:1.1rem; }
        .wz-callout svg { flex-shrink:0; margin-top:.1rem; }
        .wz-callout-amber { background:#fff8e6; border:1px solid #f2dfa8; color:#8a6d1a; }
        .wz-callout-blue  { background:#eef4ff; border:1px solid #c9dbfc; color:#1e4fd8; }

        /* ---------- File dropzone ---------- */
        .wz-file { display:block; border:1.5px dashed #d9c6c3; border-radius:14px; background:#fdf7f6; padding:1.5rem 1.2rem; text-align:center; cursor:pointer; transition:border-color .2s, background .2s; }
        .wz-file:hover { border-color:#a63a2e; background:#fdf1ef; }
        .wz-file input { display:none; }
        .wz-file-name { font-size:.9rem; font-weight:600; color:#7a231d; }
        .wz-file-hint { font-size:.78rem; color:#9b8f8d; }

        /* ---------- Review ---------- */
        .wz-review-card { border:1px solid #eee0de; border-radius:16px; padding:1.2rem 1.3rem; margin-bottom:1.1rem; background:#fff; }
        .wz-review-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:.6rem; }
        .wz-review-head h6 { font-weight:700; margin:0; color:#3d2b29; }
        .wz-edit { border:none; background:none; color:#7a231d; font-size:.82rem; font-weight:700; text-decoration:underline; padding:0; }
        .wz-review-row { display:flex; justify-content:space-between; gap:1.2rem; padding:.45rem 0; border-bottom:1px dashed #f0e6e5; font-size:.9rem; }
        .wz-review-row:last-child { border-bottom:0; }
        .wz-review-row .k { color:#8b7f7d; min-width:45%; }
        .wz-review-row .v { font-weight:600; text-align:right; word-break:break-word; }
        .wz-badge { font-size:.72rem; font-weight:700; padding:.25rem .65rem; border-radius:99px; }
        .wz-badge-amber { background:#fff3d6; color:#9a6b00; border:1px solid #f2dfa8; }

        .wz-nav { display:flex; gap:.75rem; margin-top:1.6rem; }
        textarea.form-control { min-height:100px; }
    </style>

    <div class="auth-shell">

        <!-- ================= LEFT BRAND PANEL + STEPPER ================= -->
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

            <!-- Stepper -->
            <div class="wz-stepper" style="position:relative; z-index:1;">
                <div class="wz-side-item is-active" data-side="1">
                    <span class="wz-side-num"><span class="num">1</span>
                        <svg class="check" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    </span>
                    <div>
                        <p class="wz-side-title">Organization Information</p>
                        <p class="wz-side-sub">Details, blood storage &amp; documents</p>
                    </div>
                </div>
                <div class="wz-side-item" data-side="2">
                    <span class="wz-side-num"><span class="num">2</span>
                        <svg class="check" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    </span>
                    <div>
                        <p class="wz-side-title">Account Information</p>
                        <p class="wz-side-sub">Login credentials</p>
                    </div>
                </div>
                <div class="wz-side-item" data-side="3">
                    <span class="wz-side-num"><span class="num">3</span>
                        <svg class="check" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    </span>
                    <div>
                        <p class="wz-side-title">Review &amp; Submit</p>
                        <p class="wz-side-sub">Confirm registration</p>
                    </div>
                </div>
            </div>

            <div style="flex:1;"></div>

            <div class="quote-card" style="position:relative; z-index:1;">
                <span class="d-block fw-bold mb-1" style="font-size:2rem; line-height:1; color:rgba(255,255,255,.4);">&ldquo;</span>
                <p class="small mb-0" style="opacity:.9;">Every facility connected means faster help for the patients who need it most.</p>
            </div>

            <p class="small mt-4 mb-0" style="color:rgba(255,255,255,.55); position:relative; z-index:1;">&copy; {{ date('Y') }} {{ config('app.name', 'BloodLink') }}. All rights reserved.</p>
        </div>

        <!-- ================= RIGHT FORM PANEL ================= -->
        <div class="auth-form-panel col-lg-7 col-12">
            <div class="auth-card" style="max-width:660px;">

                <!-- mobile-only brand mark -->
                <a href="{{ url('/') }}" class="d-lg-none d-flex align-items-center gap-2 fw-bold text-decoration-none mb-3 justify-content-center">
                    <svg width="30" height="30" viewBox="0 0 34 34" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M17 3C9 3 3 8.8 3 16.2c0 8.4 8 12.6 14 14.6 6-2 14-6.2 14-14.6C31 8.8 25 3 17 3Z" fill="#7a231d"/>
                        <circle cx="17" cy="14.5" r="3.4" fill="#fff"/>
                        <path d="M17 18.2c-3.4 0-6.2 2-6.2 5.6h12.4c0-3.6-2.8-5.6-6.2-5.6Z" fill="#fff"/>
                    </svg>
                    <span class="text-brand">{{ strtoupper(config('app.name', 'BloodLink')) }}</span>
                </a>

                <span class="wz-chip" id="wzStepChip">Step 1 of 3</span>
                <h2 class="fw-bold mb-1" id="wzStepTitle">Organization Information</h2>
                <p class="text-secondary mb-3" id="wzStepSub">Let’s start by providing your organization’s basic information.</p>

                <div class="wz-progress"><div id="wzProgressBar" style="width:33.33%;"></div></div>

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

                <x-auth-session-status class="mb-4" :status="session('status')" />

                <form id="orgRegForm" method="POST" action="{{ route('auth.registerOrganization') }}" enctype="multipart/form-data">
                    @csrf

                    <!-- ============================================================= -->
                    <!-- STEP 1 · ORGANIZATION INFORMATION                             -->
                    <!-- ============================================================= -->
                    <div class="wz-step" data-step="1">

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label small fw-semibold">Organization Name <span class="text-danger">*</span></label>
                                <input id="name" type="text" class="form-control" name="name" value="{{ old('name') }}" placeholder="Enter organization name" required autofocus autocomplete="organization">
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            </div>
                            <div class="col-md-6">
                                <label for="type" class="form-label small fw-semibold">Organization Type <span class="text-danger">*</span></label>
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
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="city" class="form-label small fw-semibold">City <span class="text-danger">*</span></label>
                                <input id="city" type="text" class="form-control" name="city" value="{{ old('city') }}" placeholder="e.g. Cebu City" required>
                                <x-input-error :messages="$errors->get('city')" class="mt-2" />
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Pin Your Location <span class="text-danger">*</span></label>
                            <div id="orgLocationMap" style="height: 320px; border-radius: 14px; border: 1.5px solid #e9dcda; overflow: hidden;"></div>
                            <div class="form-text small mt-2">Click anywhere on the map to drop a pin at your organization's location. Search for a place first if it helps.</div>
                            <div class="input-icon-group mt-2">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                                <input type="text" id="orgMapSearch" class="form-control" placeholder="Search for a place or address...">
                            </div>
                            <input type="hidden" id="latitude" name="latitude" value="{{ old('latitude') }}" required>
                            <input type="hidden" id="longitude" name="longitude" value="{{ old('longitude') }}" required>
                            <div id="orgLatLngPreview" class="small text-secondary mt-2" style="display:none;">
                                <i class="bi bi-geo-alt-fill" style="color:#7a231d;"></i> Pinned: <span id="orgLatLngText"></span>
                            </div>
                            <x-input-error :messages="$errors->get('latitude')" class="mt-2" />
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="phone" class="form-label small fw-semibold">Contact Number <span class="text-danger">*</span></label>
                                <div class="input-icon-group">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/></svg>
                                    <input id="phone" type="tel" class="form-control" name="phone" value="{{ old('phone') }}" placeholder="Enter contact number" required autocomplete="tel">
                                </div>
                                <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label small fw-semibold">Official Email Address <span class="text-danger">*</span></label>
                                <div class="input-icon-group">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                                    <input id="email" type="email" class="form-control" name="email" value="{{ old('email') }}" placeholder="Enter email address" required autocomplete="username">
                                </div>
                                <x-input-error :messages="$errors->get('email')" class="mt-2" />
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="representative" class="form-label small fw-semibold">Organization Representative <span class="text-danger">*</span></label>
                                <input id="representative" type="text" class="form-control" name="representative" value="{{ old('representative') }}" placeholder="Enter full name" required>
                                <x-input-error :messages="$errors->get('representative')" class="mt-2" />
                            </div>
                            <div class="col-md-6">
                                <label for="position" class="form-label small fw-semibold">Position / Role <span class="text-danger">*</span></label>
                                <input id="position" type="text" class="form-control" name="position" value="{{ old('position') }}" placeholder="e.g. Medical Director" required>
                                <x-input-error :messages="$errors->get('position')" class="mt-2" />
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label small fw-semibold">Organization Description</label>
                            <textarea id="description" class="form-control" name="description" placeholder="Tell us about your organization (services, capacity, service area)">{{ old('description') }}</textarea>
                            <x-input-error :messages="$errors->get('description')" class="mt-2" />
                        </div>

                        <!-- Blood storage question -->
                        <p class="wz-section-title mt-4">Does your organization operate its own blood storage facility?</p>

                        <label class="wz-choice">
                            <input type="radio" name="has_blood_storage" value="yes" {{ old('has_blood_storage') == 'yes' ? 'checked' : '' }}>
                            <span>
                                <strong>Yes, we have our own blood storage</strong>
                                <small>You will provide your storage facility details for admin verification.</small>
                            </span>
                        </label>
                        <label class="wz-choice">
                            <input type="radio" name="has_blood_storage" value="no" {{ old('has_blood_storage') == 'no' ? 'checked' : '' }}>
                            <span>
                                <strong>No, we do not have our own blood storage</strong>
                                <small>You can still conduct donation drives using verified partner facilities.</small>
                            </span>
                        </label>
                        <x-input-error :messages="$errors->get('has_blood_storage')" class="mt-2" />

                        <!-- Storage facility details (shown when "Yes" is selected) -->
                        <div id="facilityFields" class="d-none">
                            <p class="wz-section-title mt-4">Storage Facility Details</p>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="facility_name" class="form-label small fw-semibold">Facility Name <span class="text-danger">*</span></label>
                                    <input id="facility_name" type="text" class="form-control" name="facility_name" value="{{ old('facility_name') }}" placeholder="Enter facility name">
                                    <x-input-error :messages="$errors->get('facility_name')" class="mt-2" />
                                </div>
                                <div class="col-md-6">
                                    <label for="facility_type" class="form-label small fw-semibold">Facility Type <span class="text-danger">*</span></label>
                                    <input id="facility_type" type="text" class="form-control" name="facility_type" value="{{ old('facility_type') }}" placeholder="e.g. Blood bank, Hospital laboratory">
                                    <x-input-error :messages="$errors->get('facility_type')" class="mt-2" />
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="facility_address" class="form-label small fw-semibold">Facility Address <span class="text-danger">*</span></label>
                                <input id="facility_address" type="text" class="form-control" name="facility_address" value="{{ old('facility_address') }}" placeholder="Enter facility address">
                                <x-input-error :messages="$errors->get('facility_address')" class="mt-2" />
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="facility_contact" class="form-label small fw-semibold">Facility Contact Number <span class="text-danger">*</span></label>
                                    <input id="facility_contact" type="tel" class="form-control" name="facility_contact" value="{{ old('facility_contact') }}" placeholder="Enter contact number">
                                    <x-input-error :messages="$errors->get('facility_contact')" class="mt-2" />
                                </div>
                                <div class="col-md-6">
                                    <label for="facility_person" class="form-label small fw-semibold">Responsible Person <span class="text-danger">*</span></label>
                                    <input id="facility_person" type="text" class="form-control" name="facility_person" value="{{ old('facility_person') }}" placeholder="Enter full name">
                                    <x-input-error :messages="$errors->get('facility_person')" class="mt-2" />
                                </div>
                            </div>
                        </div>

                        <!-- Info note (shown when "No" is selected) -->
                        <div id="noStorageNote" class="wz-callout wz-callout-blue d-none">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><path d="M12 8v5m0 3h.01"/></svg>
                            <span>No problem — you can still organize donation drives using verified partner facilities.</span>
                        </div>

                        <!-- Supporting documents -->
                        <div class="mt-4">
                            <label class="form-label small fw-semibold">Organization Verification Document</label>
                            <label class="wz-file">
                                <input type="file" name="verification_document" accept=".pdf,.jpg,.jpeg,.png" required>
                                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#a63a2e" stroke-width="1.6" style="margin-bottom:.4rem;"><path d="M12 16V4m0 0 4 4m-4-4L8 8"/><path d="M4 15v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/></svg>
                                <div class="wz-file-name">Drag and drop file here, or click to upload</div>
                                <div class="wz-file-hint">Max 10MB &bull; PDF, JPG, PNG</div>
                            </label>
                            <x-input-error :messages="$errors->get('verification_document')" class="mt-2" />
                        </div>

                        <div class="wz-nav">
                            <button type="button" class="btn btn-brand fw-bold px-4 py-2 rounded-3 ms-auto" data-next="2">Next: Account Information &rarr;</button>
                        </div>
                    </div>

                    <!-- ============================================================= -->
                    <!-- STEP 2 · ACCOUNT INFORMATION                                  -->
                    <!-- ============================================================= -->
                    <div class="wz-step d-none" data-step="2">

                        <p class="wz-section-title">Create the account to manage your organization on {{ config('app.name', 'BloodLink') }}.</p>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="account_name" class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                                <input id="account_name" type="text" class="form-control" name="account_name" value="{{ old('account_name') }}" placeholder="Enter your full name" required autocomplete="name">
                                <div class="form-text small">Auto-filled from your organization representative.</div>
                                <x-input-error :messages="$errors->get('account_name')" class="mt-2" />
                            </div>
                            <div class="col-md-6">
                                <label for="account_email" class="form-label small fw-semibold">Email Address <span class="text-danger">*</span></label>
                                <div class="input-icon-group">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                                    <input id="account_email" type="email" class="form-control" name="account_email" value="{{ old('account_email') }}" placeholder="Enter your email address" required autocomplete="username">
                                </div>
                                <div class="form-text small">Auto-filled from your official organization email.</div>
                                <x-input-error :messages="$errors->get('account_email')" class="mt-2" />
                            </div>
                        </div>

                        <div class="row g-3 mb-2">
                            <div class="col-md-6">
                                <label for="password" class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
                                <div class="input-icon-group position-relative">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                                    <input id="password" type="password" class="form-control" name="password" placeholder="Enter password" required autocomplete="new-password" style="padding-right:2.6rem;">
                                    <button type="button" class="toggle-password" aria-label="Show password">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                </div>
                                <x-input-error :messages="$errors->get('password')" class="mt-2" />
                            </div>
                            <div class="col-md-6">
                                <label for="password_confirmation" class="form-label small fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                                <div class="input-icon-group position-relative">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="m9.5 15 2 2 3.5-3.5"/></svg>
                                    <input id="password_confirmation" type="password" class="form-control" name="password_confirmation" placeholder="Confirm password" required autocomplete="new-password" style="padding-right:2.6rem;">
                                    <button type="button" class="toggle-password" aria-label="Show password">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                </div>
                                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
                            </div>
                        </div>
                        <p id="pwMismatch" class="small text-danger d-none mb-2">Passwords do not match.</p>

                        <div class="wz-nav">
                            <button type="button" class="btn btn-outline-secondary fw-bold px-4 py-2 rounded-3" data-back="1">&larr; Back</button>
                            <button type="button" class="btn btn-brand fw-bold px-4 py-2 rounded-3 ms-auto" data-next="3">Next: Review &amp; Submit &rarr;</button>
                        </div>
                    </div>

                    <!-- ============================================================= -->
                    <!-- STEP 3 · REVIEW & SUBMIT                                      -->
                    <!-- ============================================================= -->
                    <div class="wz-step d-none" data-step="3">

                        <p class="wz-section-title">Please review your information before submitting.</p>

                        <!-- Organization -->
                        <div class="wz-review-card">
                            <div class="wz-review-head">
                                <h6>Organization Information</h6>
                                <button type="button" class="wz-edit" data-goto="1">Edit</button>
                            </div>
                            <div class="wz-review-row"><span class="k">Organization Name</span><span class="v" data-review="name">—</span></div>
                            <div class="wz-review-row"><span class="k">Organization Type</span><span class="v" data-review="type">—</span></div>
                            <div class="wz-review-row"><span class="k">Contact Number</span><span class="v" data-review="phone">—</span></div>
                            <div class="wz-review-row"><span class="k">Official Email</span><span class="v" data-review="email">—</span></div>
                            <div class="wz-review-row"><span class="k">Representative</span><span class="v" data-review="representative">—</span></div>
                            <div class="wz-review-row"><span class="k">Position / Role</span><span class="v" data-review="position">—</span></div>
                            <div class="wz-review-row"><span class="k">Own Blood Storage</span><span class="v" id="rvStorage">—</span></div>
                            <div id="rvFacilityRows" class="d-none">
                                <div class="wz-review-row"><span class="k">Facility Name</span><span class="v" data-review="facility_name">—</span></div>
                                <div class="wz-review-row"><span class="k">Facility Address</span><span class="v" data-review="facility_address">—</span></div>
                                <div class="wz-review-row"><span class="k">Facility Type</span><span class="v" data-review="facility_type">—</span></div>
                                <div class="wz-review-row"><span class="k">Facility Contact</span><span class="v" data-review="facility_contact">—</span></div>
                                <div class="wz-review-row"><span class="k">Responsible Person</span><span class="v" data-review="facility_person">—</span></div>
                            </div>
                            <div class="wz-review-row"><span class="k">Verification Document</span><span class="v" data-review="verification_document">—</span></div>
                            <div class="wz-review-row"><span class="k">Storage Verification</span><span class="v" id="rvStorageBadge">—</span></div>
                        </div>

                        <!-- Account -->
                        <div class="wz-review-card">
                            <div class="wz-review-head">
                                <h6>Account Information</h6>
                                <button type="button" class="wz-edit" data-goto="2">Edit</button>
                            </div>
                            <div class="wz-review-row"><span class="k">Full Name</span><span class="v" data-review="account_name">—</span></div>
                            <div class="wz-review-row"><span class="k">Email Address</span><span class="v" data-review="account_email">—</span></div>
                            <div class="wz-review-row"><span class="k">Password</span><span class="v" data-review="password">—</span></div>
                        </div>

                        <div class="form-check mb-3">
                            <input id="terms" type="checkbox" class="form-check-input" name="terms" value="1" required {{ old('terms') ? 'checked' : '' }}>
                            <label for="terms" class="form-check-label small text-secondary">
                                I confirm that the information provided is accurate, and I agree to the
                                <a href="#" class="fw-semibold text-brand">terms of service</a>.
                            </label>
                            <x-input-error :messages="$errors->get('terms')" class="mt-2" />
                        </div>

                        <div class="wz-nav">
                            <button type="button" class="btn btn-outline-secondary fw-bold px-4 py-2 rounded-3" data-back="2">&larr; Back</button>
                            <button type="submit" class="btn btn-brand fw-bold px-4 py-2 rounded-3 ms-auto">Submit Registration</button>
                        </div>
                    </div>

                </form>

                <p class="text-center small text-secondary mt-4 mb-0">
                    Already registered?
                    <a href="{{ route('login', ['portal' => 'organization']) }}" class="fw-semibold text-brand">Sign in</a>
                </p>

            </div>
        </div>

    </div>


    


 <script>
    (function () {
        const form       = document.getElementById('orgRegForm');
        const steps      = [...form.querySelectorAll('.wz-step')];
        const sideItems  = [...document.querySelectorAll('.wz-side-item')];
        const chip       = document.getElementById('wzStepChip');
        const title      = document.getElementById('wzStepTitle');
        const sub        = document.getElementById('wzStepSub');
        const bar        = document.getElementById('wzProgressBar');
        const STEP_COUNT = 3;

        const META = {
            1: ['Organization Information', 'Let’s start by providing your organization’s basic information.'],
            2: ['Account Information',       'Create the account to manage your organization on BloodLink.'],
            3: ['Review & Submit',           'Please review your information before submitting.'],
        };

        let current = 1;

        function showStep(n) {
            current = n;
            steps.forEach(s => s.classList.toggle('d-none', +s.dataset.step !== n));
            chip.textContent  = `Step ${n} of ${STEP_COUNT}`;
            title.textContent = META[n][0];
            sub.textContent   = META[n][1];
            bar.style.width   = (n / STEP_COUNT * 100) + '%';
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

            if (n === 1) {
                const lat = document.getElementById('latitude').value;
                const lng = document.getElementById('longitude').value;
                if (!lat || !lng) {
                    alert('Please click the map to pin your organization\'s location before continuing.');
                    document.getElementById('orgLocationMap').scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return false;
                }
            }

            const invalid = [...step.querySelectorAll('input, select, textarea')].find(el => !el.checkValidity());
            if (invalid) { invalid.reportValidity(); invalid.focus(); return false; }
            return true;
        }

        form.querySelectorAll('[data-next]').forEach(btn => btn.addEventListener('click', () => {
            const n = +btn.dataset.next;
            if (n === 3) {
                const pw  = form.password.value;
                const pwc = form.password_confirmation.value;
                const msg = document.getElementById('pwMismatch');
                if (pw !== pwc) { msg.classList.remove('d-none'); form.password_confirmation.focus(); return; }
                msg.classList.add('d-none');
            }
            if (validateStep(n - 1)) showStep(n);
        }));
        form.querySelectorAll('[data-back]').forEach(btn => btn.addEventListener('click', () => showStep(+btn.dataset.back)));
        document.querySelectorAll('[data-goto]').forEach(btn => btn.addEventListener('click', () => showStep(+btn.dataset.goto)));

        const facilityBox = document.getElementById('facilityFields');
        const noNote      = document.getElementById('noStorageNote');
        function syncStorage() {
            const sel = form.querySelector('[name="has_blood_storage"]:checked');
            const yes = sel && sel.value === 'yes';
            if (facilityBox) {
                facilityBox.classList.toggle('d-none', !yes);
                facilityBox.querySelectorAll('input:not([type=file]), select').forEach(el => el.required = yes);
            }
            if (noNote) noNote.classList.toggle('d-none', !(sel && sel.value === 'no'));
        }
        form.querySelectorAll('[name="has_blood_storage"]').forEach(r => r.addEventListener('change', syncStorage));
        syncStorage();

        let nameTouched  = false;
        let emailTouched = false;
        form.representative.addEventListener('input', () => { if (!nameTouched)  form.account_name.value  = form.representative.value; });
        form.email.addEventListener('input',         () => { if (!emailTouched) form.account_email.value = form.email.value; });
        form.account_name.addEventListener('input',  () => { nameTouched  = true; });
        form.account_email.addEventListener('input', () => { emailTouched = true; });

        form.querySelectorAll('.wz-file input').forEach(inp => {
            inp.addEventListener('change', () => {
                const nameEl = inp.closest('.wz-file').querySelector('.wz-file-name');
                nameEl.textContent = inp.files[0] ? inp.files[0].name : 'Drag and drop file here, or click to upload';
            });
        });

        function buildReview() {
            form.querySelectorAll('[data-review]').forEach(el => {
                const field = form.querySelector(`[name="${el.dataset.review}"]`);
                if (!field) return;
                let val;
                if (field.type === 'file')            val = field.files[0] ? field.files[0].name : 'Not attached';
                else if (field.type === 'password')   val = field.value ? '••••••••' : '—';
                else if (field.tagName === 'SELECT')  val = field.selectedOptions[0] && field.value ? field.selectedOptions[0].text : '—';
                else                                  val = field.value;
                el.textContent = val || '—';
            });
            const sel = form.querySelector('[name="has_blood_storage"]:checked');
            const owns = sel && sel.value === 'yes';
            document.getElementById('rvStorage').textContent = !sel ? '—' : (owns ? 'Yes — own storage' : 'No own storage');
            document.getElementById('rvFacilityRows').classList.toggle('d-none', !owns);
            document.getElementById('rvStorageBadge').innerHTML = owns
                ? '<span class="wz-badge wz-badge-amber">Pending Verification</span>'
                : '<span class="text-secondary">Not applicable</span>';
        }

        document.querySelectorAll('.toggle-password').forEach(btn => {
            btn.addEventListener('click', () => {
                const input = btn.parentElement.querySelector('input');
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            });
        });

        const stepFieldMap = {
            1: ['name','type','phone','email','representative','position','description',
                'has_blood_storage','facility_name','facility_address','facility_type',
                'facility_contact','facility_person','verification_document'],
            2: ['account_name','account_email','password','password_confirmation'],
            3: ['terms'],
        };
        const errorFields = @json(array_keys($errors->getMessages()));
        if (errorFields.length) {
            let targetStep = 1;
            outer:
            for (const [step, fields] of Object.entries(stepFieldMap)) {
                for (const f of fields) {
                    if (errorFields.includes(f)) { targetStep = +step; break outer; }
                }
            }
            showStep(targetStep);
        }
    })();
</script>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
    (function () {
        const defaultCenter = [10.3157, 123.8854];
        const map = L.map('orgLocationMap').setView(defaultCenter, 12);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        }).addTo(map);

        let marker = null;
        const latInput = document.getElementById('latitude');
        const lngInput = document.getElementById('longitude');
        const preview = document.getElementById('orgLatLngPreview');
        const previewText = document.getElementById('orgLatLngText');

        function setPin(lat, lng) {
            if (marker) {
                marker.setLatLng([lat, lng]);
            } else {
                marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                marker.on('dragend', () => {
                    const pos = marker.getLatLng();
                    updateCoords(pos.lat, pos.lng);
                });
            }
            updateCoords(lat, lng);
        }

        function updateCoords(lat, lng) {
            latInput.value = lat.toFixed(7);
            lngInput.value = lng.toFixed(7);
            previewText.textContent = `${lat.toFixed(5)}, ${lng.toFixed(5)}`;
            preview.style.display = 'block';
        }

        map.on('click', (e) => {
            setPin(e.latlng.lat, e.latlng.lng);
        });

        const oldLat = parseFloat(latInput.value);
        const oldLng = parseFloat(lngInput.value);
        if (!isNaN(oldLat) && !isNaN(oldLng)) {
            map.setView([oldLat, oldLng], 15);
            setPin(oldLat, oldLng);
        }

        const searchInput = document.getElementById('orgMapSearch');
        searchInput.addEventListener('keydown', (e) => {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            const query = searchInput.value.trim();
            if (!query) return;

            fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(query)}`)
                .then(r => r.json())
                .then(results => {
                    if (!results.length) {
                        alert('No results found for that search. Try a different query or click the map directly.');
                        return;
                    }
                    const { lat, lon } = results[0];
                    map.setView([parseFloat(lat), parseFloat(lon)], 15);
                    setPin(parseFloat(lat), parseFloat(lon));
                })
                .catch(() => alert('Search failed. Please try clicking the map directly.'));
        });

        document.querySelectorAll('[data-goto="1"], [data-back="1"]').forEach(btn => {
            btn.addEventListener('click', () => setTimeout(() => map.invalidateSize(), 50));
        });
    })();
</script>

</x-guest-layout>