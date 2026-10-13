<x-landingPage.sidebar heading="Request Blood" subheading="Find a nearby blood bank or facility you can request from">

    @php
        // Placeholder — replace with real facilities from your BloodBank model,
        // e.g. BloodBank::withDistanceFrom($userLat, $userLng)->get().
        // $facilities = [
        //     [
        //         'name' => 'Cebu City Medical Center', 'city' => 'Cebu City',
        //         'address' => 'Osmeña Blvd, Cebu City, 6000 Cebu',
        //         'lat' => 10.29785, 'lng' => 123.89285,
        //         'distance' => 1.2, 'status' => 'Open Now', 'phone' => '(032) 123 4567',
        //         'types' => ['A+','A-','B+','O+','O-'],
        //     ],
        //     [
        //         'name' => 'Vicente Sotto Memorial Medical Center', 'city' => 'Cebu City',
        //         'address' => 'B. Rodriguez St, Cebu City, 6000 Cebu',
        //         'lat' => 10.30807, 'lng' => 123.89129,
        //         'distance' => 2.8, 'status' => 'Open Now', 'phone' => '(032) 253 9891',
        //         'types' => ['A+','B+','O+','AB+'],
        //     ],
        //     [
        //         'name' => "Cebu Doctors' University Hospital", 'city' => 'Mandaue City',
        //         'address' => 'F. Ramos St, Cebu City, 6000 Cebu',
        //         'lat' => 10.31449, 'lng' => 123.89196,
        //         'distance' => 3.6, 'status' => 'Closed', 'phone' => '(032) 253 1731',
        //         'types' => ['A+','A-','B+','B-','O+','O-'],
        //     ],
        //     [
        //         'name' => 'Cebu Red Cross Chapter', 'city' => 'Cebu City',
        //         'address' => 'M.J. Cuenco Ave, Cebu City, 6000 Cebu',
        //         'lat' => 10.2945, 'lng' => 123.8815,
        //         'distance' => 4.5, 'status' => 'Open Now', 'phone' => '(032) 254 5011',
        //         'types' => ['O+','O-','A+','B+'],
        //     ],
        //     [
        //         'name' => 'Mandaue City Health Office', 'city' => 'Mandaue City',
        //         'address' => 'A.C. Cortes Ave, Mandaue City, 6014 Cebu',
        //         'lat' => 10.3236, 'lng' => 123.9436,
        //         'distance' => 6.3, 'status' => 'Open Now', 'phone' => '(032) 344 2222',
        //         'types' => ['A+','A-','B+','O+'],
        //     ],
        // ];


        $facilities = $organizations; // added
    @endphp

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">

    <style>
        .fdd { color: #1C1C1E; }

        /* Banner */
        .fdd-banner { position: relative; overflow: visible; background: #7A231D; border-radius: 20px; padding: 2.1rem 2.25rem; }
        .fdd-banner .eyebrow { color: #F0B8AE; font-weight: 700; font-size: .82rem; letter-spacing: .04em; display: flex; align-items: center; gap: .4rem; }
        .fdd-banner h1 { color: #fff; font-weight: 800; font-size: 1.9rem; margin: .3rem 0 .6rem; letter-spacing: -0.01em; }
        .fdd-banner p { color: rgba(255,255,255,.82); max-width: 32rem; margin: 0; }
        .fdd-banner .art { position: absolute; right: 1.75rem; top: 50%; transform: translateY(-50%); }
        .fdd-banner .art-icon { width: 64px; height: 64px; border-radius: 50%; background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.28); display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.6rem; }
        @media (max-width: 767.98px) { .fdd-banner .art { display: none; } }

        /* Search bar */
        .fdd-search-row { background: #fff; border: 1px solid #EFEAE6; border-radius: 14px; padding: .6rem; display: flex; flex-wrap: wrap; gap: .6rem; }
        .fdd-search-row .search-field { flex: 1 1 220px; position: relative; }
        .fdd-search-row .search-field i { position: absolute; top: 50%; left: .9rem; transform: translateY(-50%); color: #9A968F; }
        .fdd-search-row input[type="text"] { width: 100%; border: 1px solid #EFEAE6; border-radius: 10px; padding: .6rem .9rem .6rem 2.6rem; font-size: .875rem; }

        .fdd-count { color: #6B6862; font-size: .875rem; }

        /* Map panel */
        .fddm-map-panel { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; overflow: hidden; }
        #fddFacilityMap { height: 600px; width: 100%; }
        @media (max-width: 991.98px) { #fddFacilityMap { height: 380px; } }

        .fddm-popup .leaflet-popup-content-wrapper { border-radius: 12px; padding: 0; }
        .fddm-popup .leaflet-popup-content { margin: 0; width: 230px !important; }
        .fddm-popup-inner { padding: .85rem .95rem; }
        .fddm-popup-inner .name { font-weight: 700; font-size: .86rem; }
        .fddm-popup-inner .meta { color: #6B6862; font-size: .74rem; margin-top: .2rem; display: flex; align-items: center; gap: .3rem; }
        .fddm-popup-status { display: inline-flex; align-items: center; gap: .3rem; font-size: .68rem; font-weight: 700; padding: .15rem .5rem; border-radius: 999px; margin-top: .5rem; }
        .fddm-status-open { background: #DFF3E6; color: #2F7B4C; }
        .fddm-status-closed { background: #F1EDE9; color: #6B6862; }
        .fddm-popup-btn { display: block; text-align: center; margin-top: .65rem; background: #7A231D; color: #fff; border: 0; border-radius: 8px; padding: .45rem; font-size: .78rem; font-weight: 700; text-decoration: none; }
        .fddm-popup-btn:hover { background: #611B16; color: #fff; }
        /* Leaflet colours every link in a popup blue; this must win over it. */
        .leaflet-container a.fddm-popup-btn, .leaflet-container a.fddm-popup-btn:hover { color: #fff; }

        /* Facility card list (right column) */
        .fddf-list { max-height: 600px; overflow-y: auto; padding-right: .25rem; }
        @media (max-width: 991.98px) { .fddf-list { max-height: none; } }

        .fddf-card { background: #fff; border: 1px solid #EFEAE6; border-radius: 14px; padding: 1rem 1.1rem; margin-bottom: .75rem; cursor: pointer; transition: box-shadow .15s ease, transform .15s ease, border-color .15s ease; }
        .fddf-card:hover, .fddf-card.active { box-shadow: 0 8px 20px rgba(28,28,30,.07); transform: translateY(-1px); border-color: #D9C3B6; }

        .fddf-card-top { display: flex; align-items: flex-start; gap: .75rem; }
        .fddf-icon { width: 42px; height: 42px; border-radius: 10px; flex-shrink: 0; background: linear-gradient(135deg, #E9D8CF 0%, #D9C3B6 100%); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.05rem; }
        .fddf-card-body { flex: 1; min-width: 0; }
        .fddf-card-body .name { font-weight: 700; font-size: .9rem; }
        .fddf-card-body .meta { color: #6B6862; font-size: .78rem; margin-top: .15rem; }

        .fddf-status { font-size: .68rem; font-weight: 700; padding: .2rem .55rem; border-radius: 999px; white-space: nowrap; flex-shrink: 0; }
        .fddf-status-open { background: #DFF3E6; color: #2F7B4C; }
        .fddf-status-closed { background: #F1EDE9; color: #6B6862; }

        .fddf-tags { margin-top: .6rem; display: flex; flex-wrap: wrap; gap: .3rem; }
        .fddf-tag { background: #FBE3E1; color: #A6322F; font-size: .68rem; font-weight: 700; padding: .12rem .5rem; border-radius: 999px; }

        .fddf-card-footer { display: flex; align-items: center; justify-content: space-between; gap: .6rem; margin-top: .75rem; padding-top: .75rem; border-top: 1px solid #F1EDE9; }
        .fddf-card-footer .dist { color: #6B6862; font-size: .78rem; }
        .fdd-btn-outline-sm { border: 1px solid #7A231D; color: #7A231D; background: #fff; border-radius: 8px; font-size: .78rem; font-weight: 700; padding: .4rem .9rem; white-space: nowrap; text-decoration: none; }
        .fdd-btn-outline-sm:hover { background: #7A231D; color: #fff; }

        /* ---------- Request form modal ---------- */
        .fdd-modal .modal-content { border: 0; border-radius: 16px; overflow: hidden; color: #1C1C1E; }
        .fdd-modal .modal-header { border-bottom: 1px solid #F1EDE9; padding: 1.1rem 1.35rem; }
        .fdd-modal .modal-title { font-weight: 700; font-size: 1.05rem; margin: 0; }
        .fdd-modal .modal-body { padding: 1.35rem; }
        .fdd-modal .modal-footer { border-top: 1px solid #F1EDE9; padding: 1rem 1.35rem; gap: .5rem; }

        .fdd-btn-primary { background: #7A231D; border: 0; color: #fff; border-radius: 10px; padding: .65rem 1.4rem; font-weight: 700; font-size: .875rem; text-decoration: none; }
        .fdd-btn-primary:hover { background: #611B16; color: #fff; }
        .fdd-btn-secondary { background: #fff; border: 1px solid #E4E1DC; color: #4A4744; border-radius: 10px; padding: .65rem 1.4rem; font-weight: 600; font-size: .875rem; }
        .fdd-btn-secondary:hover { background: #F7F4F1; }

        /* Facility strip at the top of the form (same look as the list cards) */
        .fddr-facility { display: flex; align-items: flex-start; gap: .75rem; background: #FBF8F6; border: 1px solid #EFEAE6; border-radius: 14px; padding: .9rem 1rem; margin-bottom: 1.25rem; }
        .fddr-facility .label { color: #9A968F; font-size: .72rem; font-weight: 600; }
        .fddr-facility .name { font-weight: 700; font-size: .92rem; }
        .fddr-facility .meta { color: #6B6862; font-size: .78rem; margin-top: .15rem; }
        .fddr-facility .body { flex: 1; min-width: 0; }

        .fddr-label { font-weight: 600; font-size: .82rem; color: #4A4744; margin-bottom: .35rem; display: block; }
        .fddr-label .req { color: #C0362D; }
        .fddr-control, .fddr-textarea { width: 100%; border: 1px solid #EFEAE6; border-radius: 10px; padding: .6rem .9rem; font-size: .875rem; background: #fff; color: #1C1C1E; }
        .fddr-textarea { resize: vertical; }
        .fddr-control:focus, .fddr-textarea:focus { outline: none; border-color: #C79A93; box-shadow: 0 0 0 3px rgba(122,35,29,.1); }
        .fddr-hint { color: #9A968F; font-size: .76rem; margin-top: .4rem; }

        /* Blood type pills — same look as the facility tags */
        .fddr-chips { display: flex; flex-wrap: wrap; gap: .45rem; }
        .fddr-chip { position: relative; margin: 0; cursor: pointer; }
        .fddr-chip input { position: absolute; inset: 0; opacity: 0; cursor: pointer; }
        .fddr-chip span { display: inline-flex; align-items: center; justify-content: center; min-width: 52px; padding: .45rem .8rem; border-radius: 999px; background: #F1EDE9; color: #6B6862; font-size: .82rem; font-weight: 700; border: 1px solid transparent; transition: background .15s ease, color .15s ease, border-color .15s ease; }
        .fddr-chip.in-stock span { background: #FBE3E1; color: #A6322F; }
        .fddr-chip:hover span { border-color: #D9C3B6; }
        .fddr-chip input:checked + span { background: #7A231D; color: #fff; border-color: #7A231D; }
        .fddr-chip input:focus-visible + span { box-shadow: 0 0 0 3px rgba(122,35,29,.25); }

        .fddr-stepper { display: flex; align-items: stretch; border: 1px solid #EFEAE6; border-radius: 10px; overflow: hidden; background: #fff; }
        .fddr-stepper:focus-within { border-color: #C79A93; box-shadow: 0 0 0 3px rgba(122,35,29,.1); }
        .fddr-stepper button { width: 42px; border: 0; background: #FBF8F6; color: #7A231D; font-size: 1.05rem; cursor: pointer; }
        .fddr-stepper button:hover { background: #F5EBE7; }
        .fddr-stepper input { flex: 1; min-width: 0; border: 0; text-align: center; font-size: .9rem; font-weight: 700; padding: .55rem 0; -moz-appearance: textfield; }
        .fddr-stepper input:focus { outline: none; }
        .fddr-stepper input::-webkit-outer-spin-button, .fddr-stepper input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }

        .fddr-drop { border: 1px dashed #D9C3B6; border-radius: 12px; padding: 1.1rem; text-align: center; color: #6B6862; font-size: .82rem; background: #FBF8F6; transition: border-color .15s ease, background .15s ease; }
        .fddr-drop.dragover { border-color: #7A231D; background: #FBE3E1; }
        .fddr-drop > i { color: #A6322F; font-size: 1.3rem; display: block; margin-bottom: .3rem; }
        .fddr-drop input[type="file"] { display: none; }
        .fddr-drop .pick { color: #7A231D; font-weight: 600; cursor: pointer; }
        .fddr-drop .picked { margin-top: .5rem; font-size: .8rem; color: #2F7B4C; font-weight: 600; display: none; }

        .fddr-summary-row { display: flex; justify-content: space-between; gap: 1rem; padding: .55rem 0; border-bottom: 1px solid #F5F2EF; font-size: .85rem; }
        .fddr-summary-row:last-child { border-bottom: 0; }
        .fddr-summary-row .k { color: #6B6862; }
        .fddr-summary-row .v { font-weight: 600; text-align: right; max-width: 60%; word-break: break-word; }

        .fddr-success-icon { width: 64px; height: 64px; border-radius: 50%; background: #E7F5EC; color: #3E8E5A; font-size: 1.9rem; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; }
        .fddr-success-title { text-align: center; font-weight: 800; font-size: 1.15rem; margin: 0; }
        .fddr-success-text { text-align: center; color: #6B6862; font-size: .85rem; margin: .4rem 0 0; }
        .fddr-success-note { background: #FBF8F6; border: 1px solid #EFEAE6; border-radius: 10px; padding: .8rem .9rem; margin-top: 1.1rem; font-size: .82rem; color: #4A4744; display: flex; gap: .55rem; align-items: flex-start; }
        .fddr-success-note i { color: #A6322F; margin-top: .1rem; }
    </style>

    <div class="fdd">

        <!-- Banner -->
        <div class="fdd-banner mb-4">
            <div class="eyebrow"><i class="bi bi-geo-alt-fill"></i> REQUEST BLOOD</div>
            <h1>Find a Blood Bank or Facility</h1>
            <p>Browse nearby blood banks and facilities, then file your request directly with the one that fits.</p>
            <div class="art"><span class="art-icon"><i class="bi bi-hospital"></i></span></div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill"></i> Your request was not submitted. Please fix the following and try again:</div>
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Search bar -->
        <div class="fdd-search-row mb-3">
            <div class="search-field">
                <i class="bi bi-search"></i>
                <input type="text" id="fddFacSearch" placeholder="Search by facility name or city...">
            </div>
        </div>

        <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="fdd-count" id="fddFacCount">Showing {{ count($facilities) }} facilities near you</span>
        </div>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="fddf-list" id="fddFacList">
                    @foreach ($facilities as $i => $f)
                        <div class="fddf-card" data-index="{{ $i }}" data-name="{{ strtolower($f['name']) }}" data-city="{{ strtolower($f['city']) }}">
                            <div class="fddf-card-top">
                                <div class="fddf-icon"><i class="bi bi-hospital"></i></div>
                                <div class="fddf-card-body">
                                    <div class="name">{{ $f['name'] }}</div>
                                    <div class="meta"><i class="bi bi-geo-alt"></i> {{ $f['address'] }}</div>
                                </div>
                                <span class="fddf-status {{ $f['status'] === 'Verified' ? 'fddf-status-open' : 'fddf-status-closed' }}">{{ $f['status'] }}</span>
                            </div>

                            <div class="fddf-tags">
                                @foreach ($f['types'] as $type)
                                    <span class="fddf-tag">{{ $type }}</span>
                                @endforeach
                            </div>

                            <div class="fddf-card-footer"> <!-- Actually need more changes, this should be km away -->
                                <div class="dist"><i class="bi bi-geo-alt"></i> {{ $f['city'] }}</div>
                                <a href="#" class="fdd-btn-outline-sm" data-file-request data-index="{{ $i }}">
                                    <i class="bi bi-send"></i> File a Request
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>

                <p id="fddFacEmpty" class="text-secondary text-center py-4" style="display:none;">
                    No facilities match your search.
                </p>
            </div>

            <div class="col-lg-7">
                <div class="fddm-map-panel">
                    <div id="fddFacilityMap"></div>
                </div>
            </div>
        </div>

    </div>

    <!-- Request form modal (opens from "File a Request" on a facility) -->
    <div class="modal fade fdd-modal" id="fddReqModal" tabindex="-1" aria-hidden="true" role="dialog" aria-labelledby="fddReqTitle">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content">

                <div class="modal-header">
                    <p class="modal-title" id="fddReqTitle"><i class="bi bi-droplet-fill" style="color:#A6322F;"></i> File a Blood Request</p>
                    <button type="button" class="btn-close" data-fdd-close aria-label="Close"></button>
                </div>

                <div class="modal-body">

                    <!-- Step 1: form -->
                    <div data-step="form">
                        <div class="fddr-facility">
                            <div class="fddf-icon"><i class="bi bi-hospital"></i></div>
                            <div class="body">
                                <div class="label">Requesting from</div>
                                <div class="name" data-fac="name"></div>
                                <div class="meta"><i class="bi bi-geo-alt"></i> <span data-fac="address"></span></div>
                                <div class="meta"><i class="bi bi-geo-alt"></i> <span data-fac="city"></span> &nbsp;&middot;&nbsp; <i class="bi bi-telephone"></i> <span data-fac="phone"></span></div>
                            </div>
                            <span class="fddf-status" data-fac="status"></span>
                        </div>

                        <form id="fddRequestForm" method="POST" action="{{ route('requests.store') }}" enctype="multipart/form-data" novalidate>
                            @csrf
                            <input type="hidden" name="organization_id" id="fddOrgId">
                            <div class="mb-3">
                                <span class="fddr-label">Blood type needed <span class="req">*</span></span>
                                <div class="fddr-chips" role="radiogroup" aria-label="Blood type">
                                    @foreach (['A+','A-','B+','B-','O+','O-','AB+','AB-'] as $i => $type)
                                        <label class="fddr-chip" data-type="{{ $type }}">
                                            <input type="radio" name="blood_type_needed" value="{{ $type }}" {{ $i === 0 ? 'required' : '' }}>
                                            <span>{{ $type }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <div class="fddr-hint">Tinted types are the ones this facility lists.</div>
                                <div class="mb-3">
                                    <span class="fddr-label">Urgency <span class="req">*</span></span>
                                    <div class="fddr-chips" role="radiogroup" aria-label="Urgency">
                                        @foreach (['low' => 'Low', 'medium' => 'Medium', 'critical' => 'Critical'] as $val => $label)
                                            <label class="fddr-chip">
                                                <input type="radio" name="urgency" value="{{ $val }}" {{ $val === 'medium' ? 'checked' : '' }}>
                                                <span>{{ $label }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="fddr-label" for="fddCity">City <span class="req">*</span></label>
                                    <input type="text" class="fddr-control" id="fddCity" name="city" placeholder="e.g. Cebu City" required>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-sm-6">
                                    <label class="fddr-label" for="fddUnits">Units needed <span class="req">*</span></label>
                                    <div class="fddr-stepper">
                                        <button type="button" id="fddUnitsMinus" aria-label="Decrease units"><i class="bi bi-dash-lg"></i></button>
                                        <input type="number" id="fddUnits" name="units_needed" value="1" min="1" required>
                                        <button type="button" id="fddUnitsPlus" aria-label="Increase units"><i class="bi bi-plus-lg"></i></button>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <label class="fddr-label" for="fddNeededBy">Needed by <span class="req">*</span></label>
                                    <input type="date" class="fddr-control" id="fddNeededBy" name="expires_at" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="fddr-label" for="fddHospital">Hospital / location of patient <span class="req">*</span></label>
                                <input type="text" class="fddr-control" id="fddHospital" name="hospital_location" placeholder="e.g. City General Hospital" required>
                            </div>

                            <div class="mb-3">
                                <label class="fddr-label" for="fddReason">Reason / purpose <span class="req">*</span></label>
                                <textarea class="fddr-textarea" id="fddReason" name="notes" rows="2" placeholder="e.g. surgery, accident, treatment" required></textarea>
                            </div>

                            <div>
                                <span class="fddr-label">Doctor's requirement / proof document <span class="req">*</span></span>
                                <div class="fddr-drop" id="fddDrop">
                                    <i class="bi bi-cloud-arrow-up"></i>
                                    <label for="fddFile" class="pick">Click to upload</label> or drag a file here
                                    <div class="fddr-hint mb-0">PDF, JPG or PNG. The blood bank uses this to confirm priority.</div>
                                    <input type="file" id="fddFile" name="document" accept=".pdf,.jpg,.jpeg,.png" required>
                                    <div class="picked" id="fddFileName"></div>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Step 2: review -->
                    <div data-step="review" style="display:none;">
                        <p class="text-secondary small mb-3">Please review the details below before sending this request.</p>
                        <div id="fddSummary">
                            <div class="fddr-summary-row"><span class="k">Requesting From</span><span class="v" data-field="bank"></span></div>
                            <div class="fddr-summary-row"><span class="k">Blood Type</span><span class="v" data-field="type"></span></div>
                            <div class="fddr-summary-row"><span class="k">Units Needed</span><span class="v" data-field="units"></span></div>
                            <div class="fddr-summary-row"><span class="k">Needed By</span><span class="v" data-field="neededBy"></span></div>
                            <div class="fddr-summary-row"><span class="k">Hospital / Location</span><span class="v" data-field="hospital"></span></div>
                            <div class="fddr-summary-row"><span class="k">Reason</span><span class="v" data-field="reason"></span></div>
                            <div class="fddr-summary-row"><span class="k">Attached Document</span><span class="v" data-field="file"></span></div>
                        </div>
                    </div>

                    <!-- Step 3: success -->
                    <div data-step="success" style="display:none;">
                        <div class="fddr-success-icon"><i class="bi bi-check-lg"></i></div>
                        <p class="fddr-success-title">Your Request Has Been Sent!</p>
                        <p class="fddr-success-text">The blood bank will review your request and reach out once it's confirmed.</p>
                        <div class="fddr-success-note">
                            <i class="bi bi-search"></i>
                            <span>While you wait, you can look at other nearby facilities in case stock is limited.</span>
                        </div>
                    </div>

                </div>

                <div class="modal-footer" data-step="form">
                    <button type="button" class="fdd-btn-secondary" data-fdd-close>Cancel</button>
                    <button type="button" class="fdd-btn-primary" id="fddReview"><i class="bi bi-send"></i> Request Blood</button>
                </div>
                <div class="modal-footer" data-step="review" style="display:none;">
                    <button type="button" class="fdd-btn-secondary" id="fddBack">Back</button>
                    <button type="submit" form="fddRequestForm" class="fdd-btn-primary" id="fddConfirmSubmit">Confirm Request</button>
                </div>
                <div class="modal-footer" data-step="success" style="display:none;">
                    <button type="button" class="fdd-btn-secondary" data-fdd-close>Done</button>
                    <button type="button" class="fdd-btn-primary" data-fdd-close data-focus-search><i class="bi bi-geo-alt"></i> See other facilities</button>
                </div>

            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        (function () {
            const facilities = @json($facilities);

            const center = facilities.length
                ? [facilities[0].lat, facilities[0].lng]
                : [10.3157, 123.8854];

            const map = L.map('fddFacilityMap').setView(center, 12);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            }).addTo(map);

            const facilityIcon = L.divIcon({
                className: '',
                html: `<svg width="28" height="28" viewBox="0 0 24 24" fill="#C0362D"><path d="M12 2C7.6 2 4 5.6 4 10c0 6 8 12 8 12s8-6 8-12c0-4.4-3.6-8-8-8z"/></svg>`,
                iconSize: [28, 28], iconAnchor: [14, 28], popupAnchor: [0, -26],
            });

            const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            const markers = [];

            facilities.forEach((f, i) => {
                const popupHtml = `
                    <div class="fddm-popup-inner">
                        <div class="name">${esc(f.name)}</div>
                        <div class="meta"><i class="bi bi-geo-alt"></i> ${esc(f.address)}</div>
                        <div class="meta"><i class="bi bi-geo-alt"></i> ${esc(f.city)}</div>
                        <span class="fddm-popup-status ${f.status === 'Verified' ? 'fddm-status-open' : 'fddm-status-closed'}">${esc(f.status)}</span>
                        <a href="#" class="fddm-popup-btn" data-file-request data-index="${i}"><i class="bi bi-send"></i> File a Request</a>
                    </div>
                `;

                const marker = L.marker([f.lat, f.lng], { icon: facilityIcon })
                    .addTo(map)
                    .bindPopup(popupHtml, { className: 'fddm-popup', closeButton: false, offset: [0, -4] });

                let closeTimer;
                const openNow = () => { clearTimeout(closeTimer); marker.openPopup(); };
                const closeSoon = () => { closeTimer = setTimeout(() => marker.closePopup(), 220); };

                marker.on('mouseover', openNow);
                marker.on('mouseout', closeSoon);
                marker.on('popupopen', () => {
                    const el = marker.getPopup().getElement();
                    if (!el) return;
                    el.addEventListener('mouseenter', openNow);
                    el.addEventListener('mouseleave', closeSoon);
                });

                markers.push(marker);
            });

            // Clicking a card pans the map to that facility and opens its popup.
            document.querySelectorAll('#fddFacList .fddf-card').forEach((card) => {
                card.addEventListener('click', (e) => {
                    if (e.target.closest('[data-file-request]')) return; // let the button behave normally
                    const i = parseInt(card.dataset.index, 10);
                    const marker = markers[i];
                    if (!marker) return;
                    map.flyTo(marker.getLatLng(), 15, { duration: 0.6 });
                    marker.openPopup();

                    document.querySelectorAll('#fddFacList .fddf-card').forEach(c => c.classList.remove('active'));
                    card.classList.add('active');
                });
            });

            // Search filter — filters cards and hides/shows matching markers.
            const searchInput = document.getElementById('fddFacSearch');
            const countLabel = document.getElementById('fddFacCount');
            const emptyMsg = document.getElementById('fddFacEmpty');

            searchInput.addEventListener('input', () => {
                const term = searchInput.value.trim().toLowerCase();
                let visible = 0;

                document.querySelectorAll('#fddFacList .fddf-card').forEach((card) => {
                    const i = parseInt(card.dataset.index, 10);
                    const match = card.dataset.name.includes(term) || card.dataset.city.includes(term);
                    card.style.display = match ? '' : 'none';

                    const marker = markers[i];
                    if (marker) {
                        if (match && !map.hasLayer(marker)) marker.addTo(map);
                        if (!match && map.hasLayer(marker)) map.removeLayer(marker);
                    }
                    if (match) visible++;
                });

                countLabel.textContent = `Showing ${visible} facilit${visible === 1 ? 'y' : 'ies'} near you`;
                emptyMsg.style.display = visible === 0 ? 'block' : 'none';
            });

            /* ================= Request form modal ================= */
            const modalEl = document.getElementById('fddReqModal');
            document.body.appendChild(modalEl); // avoids stacking-context problems inside the layout

            const form = document.getElementById('fddRequestForm');
            const units = document.getElementById('fddUnits');
            const fileInput = document.getElementById('fddFile');
            const fileNameEl = document.getElementById('fddFileName');
            const drop = document.getElementById('fddDrop');
            let current = null;

            function showStep(name) {
                modalEl.querySelectorAll('[data-step]').forEach((el) => {
                    el.style.display = el.dataset.step === name ? '' : 'none';
                });
                modalEl.querySelector('.modal-body').scrollTop = 0;
            }

            function openModal() {
                modalEl.classList.add('show');
                modalEl.style.display = 'block';
                modalEl.removeAttribute('aria-hidden');
                document.body.classList.add('modal-open');
                const backdrop = document.createElement('div');
                backdrop.className = 'modal-backdrop fade show';
                backdrop.id = 'fddReqBackdrop';
                document.body.appendChild(backdrop);
            }

            function closeModal() {
                modalEl.classList.remove('show');
                modalEl.style.display = 'none';
                modalEl.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('modal-open');
                const b = document.getElementById('fddReqBackdrop');
                if (b) b.remove();
            }

            function setFac(field, value) {
                modalEl.querySelectorAll(`[data-fac="${field}"]`).forEach((el) => { el.textContent = value; });
            }

            function openRequest(i) {
                const f = facilities[i];
                if (!f) return;
                current = f;

                document.getElementById('fddOrgId').value = f.id;

                setFac('name', f.name);
                setFac('address', f.address);
                setFac('city', f.city);
                setFac('phone', f.phone);

                const statusEl = modalEl.querySelector('.fddf-status[data-fac="status"]');
                statusEl.textContent = f.status;
                statusEl.className = 'fddf-status ' + (f.status === 'Verified' ? 'fddf-status-open' : 'fddf-status-closed');

                // Tint the blood types this facility lists.
                modalEl.querySelectorAll('.fddr-chip').forEach((chip) => {
                    chip.classList.toggle('in-stock', (f.types || []).includes(chip.dataset.type));
                });

                form.reset();
                units.value = 1;
                fileNameEl.style.display = 'none';
                document.getElementById('fddNeededBy').min = new Date().toISOString().slice(0, 10);

                showStep('form');
                openModal();
            }

            // "File a Request" on a list card or inside a map popup.
            document.addEventListener('click', (e) => {
                const btn = e.target.closest('[data-file-request]');
                if (!btn) return;
                e.preventDefault();
                map.closePopup();
                openRequest(parseInt(btn.dataset.index, 10));
            });

            // Close: X, Cancel, Done, backdrop click, Escape.
            modalEl.querySelectorAll('[data-fdd-close]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    closeModal();
                    if (btn.hasAttribute('data-focus-search')) document.getElementById('fddFacSearch').focus();
                });
            });
            modalEl.addEventListener('mousedown', (e) => { if (e.target === modalEl) closeModal(); });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && modalEl.classList.contains('show')) closeModal();
            });

            // Units stepper
            document.getElementById('fddUnitsMinus').addEventListener('click', () => {
                units.value = Math.max(1, (parseInt(units.value, 10) || 1) - 1);
            });
            document.getElementById('fddUnitsPlus').addEventListener('click', () => {
                units.value = (parseInt(units.value, 10) || 0) + 1;
            });

            // File input + drag & drop
            function showFileName() {
                if (fileInput.files.length) {
                    fileNameEl.textContent = fileInput.files[0].name;
                    fileNameEl.style.display = 'block';
                } else {
                    fileNameEl.style.display = 'none';
                }
            }
            fileInput.addEventListener('change', showFileName);
            ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.add('dragover'); }));
            ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.remove('dragover'); }));
            drop.addEventListener('drop', (e) => {
                if (e.dataTransfer.files.length) { fileInput.files = e.dataTransfer.files; showFileName(); }
            });

            // Form -> review -> success
            document.getElementById('fddReview').addEventListener('click', () => {
                if (!form.reportValidity()) return;

                const type = form.querySelector('input[name="blood_type_needed"]:checked');
                const neededBy = document.getElementById('fddNeededBy').value;
                const set = (field, value) => {
                    document.querySelector(`#fddSummary [data-field="${field}"]`).textContent = value;
                };

                set('bank', current.name);
                set('type', type ? type.value : '—');
                set('units', units.value + ' unit(s)');
                set('neededBy', neededBy ? new Date(neededBy + 'T00:00:00').toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' }) : '—');
                set('hospital', document.getElementById('fddHospital').value);
                set('reason', document.getElementById('fddReason').value);
                set('file', fileInput.files.length ? fileInput.files[0].name : 'No file attached');

                showStep('review');
            });

            document.getElementById('fddBack').addEventListener('click', () => showStep('form'));

            // document.getElementById('fddConfirmSubmit').addEventListener('click', () => {
            //     // TODO: send the request to your backend for `current` (use its id once facilities come from the DB),
            //     // e.g. fetch/axios POST with the form fields + file, including @csrf.
            //     showStep('success');
            // });
        })();
    </script>
    @endpush
</x-landingPage.sidebar>