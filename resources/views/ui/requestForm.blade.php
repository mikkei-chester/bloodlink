<x-landingPage.sidebar heading="Request Donation" subheading="Fill out the form below to request blood donation">

    @php
        // Placeholder — replace with real data from your BloodBank model / lookups.
        // $facility is expected to arrive from the "File a Request" button on the
        // facility-finder/map page, e.g. route('donation-requests.create', ['facility' => $f['id']]).
        // Falls back to a plain dropdown below if no facility was pre-selected.
        $bloodTypes = ['A+','A-','B+','B-','O+','O-','AB+','AB-'];
        $facility = $facility ?? [
            'name' => 'Cebu City Medical Center',
            'address' => 'Osmeña Blvd, Cebu City, 6000 Cebu',
            'distance' => 1.2,
            'status' => 'Open Now',
        ];
    @endphp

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

        /* Panels */
        .fdd-panel { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.35rem 1.5rem; }
        .fdd-panel-title { font-weight: 700; font-size: 1.0625rem; display: flex; align-items: center; gap: .4rem; margin-bottom: 0; }

        /* Selected facility summary (replaces the plain dropdown) */
        .fdd-facility-card { display: flex; align-items: center; gap: .85rem; border: 1px solid #EFEAE6; border-radius: 12px; padding: .85rem 1rem; background: #FBF8F6; }
        .fdd-facility-icon { width: 42px; height: 42px; border-radius: 10px; flex-shrink: 0; background: linear-gradient(135deg, #E9D8CF 0%, #D9C3B6 100%); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.05rem; }
        .fdd-facility-body { flex: 1; min-width: 0; }
        .fdd-facility-body .name { font-weight: 700; font-size: .9rem; }
        .fdd-facility-body .meta { color: #6B6862; font-size: .78rem; margin-top: .15rem; display: flex; flex-wrap: wrap; gap: .3rem .7rem; align-items: center; }
        .fdd-facility-status { font-size: .68rem; font-weight: 700; padding: .18rem .55rem; border-radius: 999px; }
        .fdd-status-open { background: #DFF3E6; color: #2F7B4C; }
        .fdd-status-closed { background: #F1EDE9; color: #6B6862; }
        .fdd-facility-change { flex-shrink: 0; color: #7A231D; font-size: .8rem; font-weight: 600; text-decoration: none; white-space: nowrap; }
        .fdd-facility-change:hover { text-decoration: underline; color: #7A231D; }

        /* Form styling */
        .fdd-form-label { font-weight: 600; font-size: .82rem; color: #4A4744; margin-bottom: .35rem; }
        .fdd-form-label .req { color: #C0362D; }
        .fdd-form-control, .fdd-form-select, .fdd-form-textarea, .fdd-form-file {
            width: 100%; border: 1px solid #EFEAE6; border-radius: 10px; padding: .55rem .8rem; font-size: .875rem; background: #fff; color: #1C1C1E;
        }
        .fdd-form-control:focus, .fdd-form-select:focus, .fdd-form-textarea:focus, .fdd-form-file:focus {
            outline: none; border-color: #C79A93; box-shadow: 0 0 0 3px rgba(122,35,29,.1);
        }
        .fdd-form-hint { color: #9A968F; font-size: .76rem; margin-top: .35rem; }
        .fdd-file-drop { border: 1px dashed #D9C3B6; border-radius: 10px; padding: 1.1rem; text-align: center; color: #6B6862; font-size: .82rem; background: #FBF8F6; }
        .fdd-file-drop i { color: #A6322F; font-size: 1.3rem; display: block; margin-bottom: .35rem; }
        .fdd-file-drop input[type="file"] { display: none; }
        .fdd-file-drop .fdd-file-label { color: #7A231D; font-weight: 600; cursor: pointer; }
        .fdd-file-name { margin-top: .5rem; font-size: .8rem; color: #3E8E5A; font-weight: 600; display: none; }

        .fdd-btn-primary { background: #7A231D; border: 0; color: #fff; border-radius: 10px; padding: .65rem 1.4rem; font-weight: 700; font-size: .875rem; }
        .fdd-btn-primary:hover { background: #611B16; color: #fff; }
        .fdd-btn-secondary { background: #fff; border: 1px solid #E4E1DC; color: #4A4744; border-radius: 10px; padding: .65rem 1.4rem; font-weight: 600; font-size: .875rem; }
        .fdd-btn-secondary:hover { background: #F7F4F1; }

        /* What happens next steps */
        .fdd-step { display: flex; gap: .7rem; align-items: flex-start; }
        .fdd-step + .fdd-step { margin-top: 1rem; }
        .fdd-step-num { flex-shrink: 0; width: 28px; height: 28px; border-radius: 50%; background: #FBE3E1; color: #A6322F; font-weight: 700; font-size: .8rem; display: flex; align-items: center; justify-content: center; }
        .fdd-step strong { display: block; font-size: .85rem; }
        .fdd-step span { color: #6B6862; font-size: .78rem; }

        /* Modals */
        .fdd-modal .modal-content { border: 0; border-radius: 16px; overflow: hidden; }
        .fdd-modal .modal-header { border-bottom: 1px solid #F1EDE9; padding: 1.1rem 1.35rem; }
        .fdd-modal .modal-title { font-weight: 700; font-size: 1.05rem; }
        .fdd-modal .modal-body { padding: 1.35rem; }
        .fdd-modal .modal-footer { border-top: 1px solid #F1EDE9; padding: 1rem 1.35rem; }

        .fdd-summary-row { display: flex; justify-content: space-between; gap: 1rem; padding: .55rem 0; border-bottom: 1px solid #F5F2EF; font-size: .85rem; }
        .fdd-summary-row:last-child { border-bottom: 0; }
        .fdd-summary-row .k { color: #6B6862; }
        .fdd-summary-row .v { font-weight: 600; text-align: right; max-width: 60%; }

        .fdd-success-icon { width: 64px; height: 64px; border-radius: 50%; background: #E7F5EC; color: #3E8E5A; font-size: 1.9rem; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; }
        .fdd-success-title { text-align: center; font-weight: 800; font-size: 1.15rem; }
        .fdd-success-text { text-align: center; color: #6B6862; font-size: .85rem; margin-top: .4rem; }
        .fdd-success-note { background: #FBF8F6; border: 1px solid #EFEAE6; border-radius: 10px; padding: .8rem .9rem; margin-top: 1.1rem; font-size: .82rem; color: #4A4744; display: flex; gap: .55rem; align-items: flex-start; }
        .fdd-success-note i { color: #A6322F; margin-top: .1rem; }
    </style>

    <div class="fdd">

        <!-- Banner -->
        <div class="fdd-banner mb-4">
            <div class="eyebrow"><i class="bi bi-droplet-fill"></i> REQUEST DONATION</div>
            <h1>Request Blood Donation</h1>
            <p>Fill out the form below and we'll send your request directly to a verified blood bank.</p>
            <div class="art"><span class="art-icon"><i class="bi bi-droplet-fill"></i></span></div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="fdd-panel">
                    <p class="fw-semibold mb-1">Post a Donation Request</p>
                    <p class="text-secondary small mb-4">Provide accurate information so the blood bank can review your request.</p>

                    <form id="fddRequestForm" novalidate>
                        <div class="mb-3">
                            <label class="fdd-form-label">Requesting From <span class="req">*</span></label>
                            <div class="fdd-facility-card">
                                <div class="fdd-facility-icon"><i class="bi bi-hospital"></i></div>
                                <div class="fdd-facility-body">
                                    <div class="name" id="fddFacilityName">{{ $facility['name'] }}</div>
                                    <div class="meta">
                                        <span><i class="bi bi-geo-alt"></i> {{ $facility['address'] }}</span>
                                        <span><i class="bi bi-signpost-split"></i> {{ $facility['distance'] }} km away</span>
                                        <span class="fdd-facility-status {{ $facility['status'] === 'Open Now' ? 'fdd-status-open' : 'fdd-status-closed' }}">{{ $facility['status'] }}</span>
                                    </div>
                                </div>
                                <a href="{{ route('donation-requests.find-facility') }}" class="fdd-facility-change">Change</a>
                                {{-- TODO: point this at your facility-finder route --}}
                            </div>
                            <input type="hidden" id="fddBank" value="{{ $facility['name'] }}">
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="fdd-form-label">Blood Type Needed <span class="req">*</span></label>
                                <select class="fdd-form-select" id="fddType" required>
                                    <option value="" selected disabled>Select type</option>
                                    @foreach ($bloodTypes as $type)
                                        <option value="{{ $type }}">{{ $type }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="fdd-form-label">Units Needed <span class="req">*</span></label>
                                <input type="number" class="fdd-form-control" id="fddUnits" value="1" min="1" required>
                            </div>
                            <div class="col-md-4">
                                <label class="fdd-form-label">Needed By <span class="req">*</span></label>
                                <input type="date" class="fdd-form-control" id="fddNeededBy" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="fdd-form-label">Hospital / Location <span class="req">*</span></label>
                            <input type="text" class="fdd-form-control" id="fddHospital" placeholder="e.g. City General Hospital" required>
                        </div>

                        <div class="mb-3">
                            <label class="fdd-form-label">Reason / Purpose <span class="req">*</span></label>
                            <textarea class="fdd-form-textarea" id="fddReason" rows="3" placeholder="e.g. surgery, accident, treatment" required></textarea>
                        </div>

                        <div class="mb-4">
                            <label class="fdd-form-label">Doctor's Requirement / Proof Document <span class="req">*</span></label>
                            <div class="fdd-file-drop">
                                <i class="bi bi-cloud-arrow-up"></i>
                                <label for="fddFile" class="fdd-file-label">Click to upload</label> or drag a file here
                                <div class="fdd-form-hint mb-0">PDF, JPG or PNG — the blood bank uses this to confirm priority level.</div>
                                <input type="file" id="fddFile" accept=".pdf,.jpg,.jpeg,.png" required>
                                <div class="fdd-file-name" id="fddFileName"></div>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="button" class="fdd-btn-secondary">Cancel</button>
                            <button type="button" class="fdd-btn-primary" id="fddOpenConfirm"><i class="bi bi-send"></i> Request Blood</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="fdd-panel">
                    <p class="fdd-panel-title"><i class="bi bi-info-circle text-primary"></i> What Happens Next?</p>
                    <div class="mt-3">
                        <div class="fdd-step">
                            <span class="fdd-step-num">1</span>
                            <div><strong>Sent to blood bank</strong><span>They check stock and review your document.</span></div>
                        </div>
                        <div class="fdd-step">
                            <span class="fdd-step-num">2</span>
                            <div><strong>Stock confirmed</strong><span>Fulfilled directly, or referred to the nearest facility with stock.</span></div>
                        </div>
                        <div class="fdd-step">
                            <span class="fdd-step-num">3</span>
                            <div><strong>Coordinate pickup</strong><span>Work with the facility to complete it.</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Confirm Request Modal -->
    <div class="modal fade fdd-modal" id="fddConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <p class="modal-title"><i class="bi bi-clipboard2-check text-primary"></i> Confirm Your Request</p>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-secondary small mb-3">Please review the details below before sending this request.</p>
                    <div id="fddSummary">
                        <div class="fdd-summary-row"><span class="k">Requesting From</span><span class="v" data-field="bank"></span></div>
                        <div class="fdd-summary-row"><span class="k">Blood Type</span><span class="v" data-field="type"></span></div>
                        <div class="fdd-summary-row"><span class="k">Units Needed</span><span class="v" data-field="units"></span></div>
                        <div class="fdd-summary-row"><span class="k">Needed By</span><span class="v" data-field="neededBy"></span></div>
                        <div class="fdd-summary-row"><span class="k">Hospital / Location</span><span class="v" data-field="hospital"></span></div>
                        <div class="fdd-summary-row"><span class="k">Reason</span><span class="v" data-field="reason"></span></div>
                        <div class="fdd-summary-row"><span class="k">Attached Document</span><span class="v" data-field="file"></span></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="fdd-btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="fdd-btn-primary" id="fddConfirmSubmit">Confirm Request</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div class="modal fade fdd-modal" id="fddSuccessModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body">
                    <div class="fdd-success-icon"><i class="bi bi-check-lg"></i></div>
                    <p class="fdd-success-title">Your Request Has Been Sent!</p>
                    <p class="fdd-success-text">The blood bank will review your request and reach out once it's confirmed.</p>
                    <div class="fdd-success-note">
                        <i class="bi bi-search"></i>
                        <span>While you wait, you can look for other nearby facilities in case stock is limited.</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="fdd-btn-secondary" data-bs-dismiss="modal">Done</button>
                    <a href="{{ route('donation-requests.find-facility') }}" class="fdd-btn-primary text-decoration-none">
                        <i class="bi bi-geo-alt"></i> Find Facilities
                    </a>
                    {{-- TODO: point this at your facility-finder route --}}
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        (function () {
            const form = document.getElementById('fddRequestForm');
            const fileInput = document.getElementById('fddFile');
            const fileNameEl = document.getElementById('fddFileName');

            fileInput.addEventListener('change', () => {
                if (fileInput.files.length) {
                    fileNameEl.textContent = fileInput.files[0].name;
                    fileNameEl.style.display = 'block';
                } else {
                    fileNameEl.style.display = 'none';
                }
            });

            // Self-contained modal open/close — doesn't depend on Bootstrap's JS
            // bundle being loaded, only on Bootstrap's CSS (for the .modal /
            // .modal-backdrop look). If bootstrap.bundle.js IS present elsewhere
            // on the page, this still works fine alongside it.
            function openModal(el) {
                el.classList.add('show');
                el.style.display = 'block';
                el.removeAttribute('aria-hidden');
                document.body.classList.add('modal-open');

                const backdrop = document.createElement('div');
                backdrop.className = 'modal-backdrop fade show';
                backdrop.dataset.for = el.id;
                document.body.appendChild(backdrop);
            }

            function closeModal(el) {
                el.classList.remove('show');
                el.style.display = 'none';
                el.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('modal-open');

                document.querySelectorAll(`.modal-backdrop[data-for="${el.id}"]`)
                    .forEach(b => b.remove());
            }

            const confirmModalEl = document.getElementById('fddConfirmModal');
            const successModalEl = document.getElementById('fddSuccessModal');

            // Wire up every close/cancel/X button inside each modal.
            [confirmModalEl, successModalEl].forEach((modalEl) => {
                modalEl.querySelectorAll('[data-bs-dismiss="modal"]').forEach((btn) => {
                    btn.addEventListener('click', () => closeModal(modalEl));
                });
            });

            document.getElementById('fddOpenConfirm').addEventListener('click', () => {
                if (!form.reportValidity()) return;

                const bankSelect = document.getElementById('fddBank');
                const typeSelect = document.getElementById('fddType');
                const neededBy = document.getElementById('fddNeededBy').value;

                const set = (field, value) => {
                    document.querySelector(`#fddSummary [data-field="${field}"]`).textContent = value;
                };

                set('bank', bankSelect.value);
                set('type', typeSelect.value);
                set('units', document.getElementById('fddUnits').value + ' unit(s)');
                set('neededBy', neededBy ? new Date(neededBy + 'T00:00:00').toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' }) : '—');
                set('hospital', document.getElementById('fddHospital').value);
                set('reason', document.getElementById('fddReason').value);
                set('file', fileInput.files.length ? fileInput.files[0].name : 'No file attached');

                openModal(confirmModalEl);
            });

            document.getElementById('fddConfirmSubmit').addEventListener('click', () => {
                // TODO: submit the form to your backend here (fetch/axios or form.submit()).
                closeModal(confirmModalEl);
                openModal(successModalEl);
            });
        })();
    </script>
    @endpush
</x-landingPage.sidebar>