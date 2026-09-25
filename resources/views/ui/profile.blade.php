<x-landingPage.sidebar heading="Donor's Profile" subheading="View and manage your personal information and donation details">

    @php
        $user = auth()->user();

        // Placeholder — replace with real data, e.g. $user->donations()->latest()->get()
        $donations = [
            ['id' => 'DON-2026-0210', 'date' => 'Aug 10, 2026', 'units' => 1, 'facility' => 'Red Cross Davao Chapter', 'type' => 'Whole Blood', 'status' => 'Completed'],
            ['id' => 'DON-2026-0198', 'date' => 'Jun 28, 2026', 'units' => 1, 'facility' => 'Davao Doctors Hospital', 'type' => 'Platelets', 'status' => 'Completed'],
            ['id' => 'DON-2026-0155', 'date' => 'May 05, 2026', 'units' => 1, 'facility' => 'Southern Philippines Medical Center', 'type' => 'Whole Blood', 'status' => 'Completed'],
        ];

        $donationStatusMeta = [
            'Completed' => ['class' => 'fddp-status-completed', 'icon' => 'bi-check-circle-fill'],
            'Scheduled' => ['class' => 'fddp-status-scheduled', 'icon' => 'bi-calendar-check'],
            'In Screening' => ['class' => 'fddp-status-screening', 'icon' => 'bi-hourglass-split'],
        ];

        $totalUnits = collect($donations)->sum('units');
    @endphp

    <style>
        .fddp { color: #1C1C1E; }

        /* Banner */
        .fddp-banner { position: relative; background: #7A231D; border-radius: 20px; padding: 2rem 2.25rem; display: flex; align-items: center; justify-content: space-between; gap: 1.5rem; flex-wrap: wrap; overflow: hidden; }
        .fddp-banner::after { content: ''; position: absolute; right: -60px; top: -60px; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.06); }
        .fddp-avatar { width: 84px; height: 84px; border-radius: 50%; flex-shrink: 0; background: linear-gradient(135deg, #E9D8CF 0%, #D9C3B6 100%); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: 800; border: 3px solid rgba(255,255,255,.35); position: relative; z-index: 1; }
        .fddp-banner .eyebrow { color: #F0B8AE; font-weight: 700; font-size: .82rem; letter-spacing: .04em; display: flex; align-items: center; gap: .4rem; }
        .fddp-banner h1 { color: #fff; font-weight: 800; font-size: 1.75rem; margin: .25rem 0 .3rem; letter-spacing: -0.01em; }
        .fddp-banner .sub { color: rgba(255,255,255,.82); font-size: .85rem; margin: 0; display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; }
        .fddp-banner .sub i { color: #F0B8AE; }
        .fddp-badge { display: inline-flex; align-items: center; gap: .35rem; background: rgba(255,255,255,.15); color: #fff; border-radius: 999px; padding: .25rem .8rem; font-size: .75rem; font-weight: 700; }
        .fddp-banner-side { display: flex; align-items: center; gap: 1.25rem; position: relative; z-index: 1; }
        .fddp-type-chip { background: #fff; border-radius: 14px; padding: .7rem 1.4rem; text-align: center; }
        .fddp-type-chip .t { color: #6B6862; font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; }
        .fddp-type-chip .v { font-size: 1.5rem; font-weight: 800; color: #A6322F; line-height: 1.1; }
        .fddp-btn-edit { background: #fff; color: #7A231D; border: 0; border-radius: 10px; padding: .65rem 1.3rem; font-weight: 700; font-size: .85rem; white-space: nowrap; display: inline-flex; align-items: center; gap: .4rem; text-decoration: none; }
        .fddp-btn-edit:hover { background: #FDEDEF; color: #7A231D; }
        .fddp-btn-edit-sm { border: 1px solid #7A231D; color: #7A231D; background: #fff; border-radius: 8px; font-size: .78rem; font-weight: 600; padding: .35rem .85rem; white-space: nowrap; display: inline-flex; align-items: center; gap: .35rem; }
        .fddp-btn-edit-sm:hover { background: #7A231D; color: #fff; }

        /* Panels */
        .fddp-panel { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.25rem 1.35rem; }
        .fddp-panel-title { font-weight: 700; font-size: 1.0625rem; display: flex; align-items: center; gap: .4rem; margin-bottom: 0; }
        .fddp-panel-title i { color: #A6322F; }
        .fddp-row { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: .65rem 0; border-bottom: 1px solid #F5F2EF; font-size: .88rem; }
        .fddp-row:last-child { border-bottom: 0; }
        .fddp-row .k { color: #6B6862; display: flex; align-items: center; gap: .5rem; flex-shrink: 0; }
        .fddp-row .v { font-weight: 600; text-align: right; word-break: break-word; }

        /* Stat cards */
        .fddp-stat { background: #fff; border: 1px solid #EFEAE6; border-radius: 14px; padding: 1rem 1.15rem; display: flex; align-items: center; gap: .8rem; }
        .fddp-stat .ic { width: 42px; height: 42px; border-radius: 10px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: 1.05rem; color: #fff; }
        .fddp-stat .num { font-weight: 800; font-size: 1.2rem; line-height: 1.1; }
        .fddp-stat .lbl { color: #6B6862; font-size: .76rem; }

        /* Donation list */
        .fddp-don-card { background: #fff; border: 1px solid #EFEAE6; border-radius: 14px; padding: 1rem 1.15rem; display: flex; align-items: center; gap: .9rem; margin-bottom: .75rem; transition: box-shadow .15s ease, transform .15s ease; }
        .fddp-don-card:hover { box-shadow: 0 8px 20px rgba(28,28,30,.06); transform: translateY(-1px); }
        .fddp-don-icon { width: 44px; height: 44px; border-radius: 10px; flex-shrink: 0; background: linear-gradient(135deg, #E9D8CF 0%, #D9C3B6 100%); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
        .fddp-don-body { flex: 1; min-width: 0; }
        .fddp-don-body .id { font-weight: 700; font-size: .88rem; }
        .fddp-don-body .meta { color: #6B6862; font-size: .78rem; margin-top: .15rem; }
        .fddp-status { font-size: .72rem; font-weight: 700; padding: .3rem .65rem; border-radius: 999px; display: inline-flex; align-items: center; gap: .3rem; white-space: nowrap; }
        .fddp-status-completed { background: #DFF3E6; color: #2F7B4C; }
        .fddp-status-scheduled { background: #FEF3D6; color: #92700F; }
        .fddp-status-screening { background: #DCEAFB; color: #2C5FA3; }

        /* Reminders */
        .fddp-reminders { background: #FCF3D9; border: none; border-radius: 16px; padding: 1.25rem 1.35rem; }
        .fddp-reminders .fddp-panel-title i { color: #B8860B; }
        .fddp-reminders ul { margin: .75rem 0 0; padding-left: 1.1rem; font-size: .85rem; color: #4A4744; }
        .fddp-reminders li { padding: .15rem 0; }

        /* Eligibility / next donation */
        .fddp-eligible { background: #DFF3E6; border: 1px solid #BFE5CC; color: #2F7B4C; border-radius: 12px; padding: .85rem 1rem; font-size: .85rem; font-weight: 600; display: flex; align-items: center; gap: .6rem; }
        .fddp-eligible i { font-size: 1.15rem; }

        /* Edit modal */
        .fddp-modal .modal-content { border: 0; border-radius: 16px; overflow: hidden; color: #1C1C1E; }
        .fddp-modal .modal-header { border-bottom: 1px solid #F1EDE9; padding: 1.1rem 1.35rem; }
        .fddp-modal .modal-title { font-weight: 700; font-size: 1.05rem; margin: 0; }
        .fddp-modal .modal-body { padding: 1.35rem; }
        .fddp-modal .modal-footer { border-top: 1px solid #F1EDE9; padding: 1rem 1.35rem; gap: .5rem; }
        .fddp-field { margin-bottom: 1rem; }
        .fddp-field label { font-size: .8rem; font-weight: 700; color: #4A4744; margin-bottom: .3rem; }
        .fddp-field .form-control { border: 1px solid #E4E1DC; border-radius: 10px; font-size: .9rem; padding: .6rem .85rem; }
        .fddp-field .form-control:focus { border-color: #7A231D; box-shadow: 0 0 0 3px rgba(122,35,29,.12); }
        .fddp-btn-primary { background: #7A231D; border: 0; color: #fff; border-radius: 10px; padding: .65rem 1.4rem; font-weight: 700; font-size: .875rem; }
        .fddp-btn-primary:hover { background: #611B16; color: #fff; }
        .fddp-btn-secondary { background: #fff; border: 1px solid #E4E1DC; color: #4A4744; border-radius: 10px; padding: .65rem 1.4rem; font-weight: 600; font-size: .875rem; }
        .fddp-btn-secondary:hover { background: #F7F4F1; }

        @media (max-width: 575.98px) {
            .fddp-banner-side { width: 100%; justify-content: space-between; }
            .fddp-don-card { flex-wrap: wrap; }
        }
    </style>

    <div class="fddp">

        <!-- Profile banner -->
        <div class="fddp-banner mb-4">
            <div class="d-flex align-items-center gap-3" style="position:relative;z-index:1;">
                <div class="fddp-avatar">
                    {{ strtoupper(substr($user->name ?? 'D', 0, 1)) }}
                </div>
                <div>
                    <div class="eyebrow"><i class="bi bi-patch-check-fill"></i> DONOR PROFILE</div>
                    <h1>{{ $user->name ?? 'Donor Name' }}</h1>
                    <p class="sub">
                        <span><i class="bi bi-geo-alt"></i> {{ $user->city ?? 'City not set' }}</span>
                        <span><i class="bi bi-telephone"></i> {{ $user->phone ?? 'No phone' }}</span>
                        <span class="fddp-badge"><i class="bi bi-patch-check-fill"></i> Verified Donor</span>
                    </p>
                </div>
            </div>
            <div class="fddp-banner-side">
                <div class="fddp-type-chip">
                    <div class="t">Blood Type</div>
                    <div class="v">{{ $user->blood_type ?? 'A+' }}</div>
                </div>
            </div>
        </div>

        <!-- Stat cards -->
        <div class="row g-3 mb-4">
            <div class="col-sm-4">
                <div class="fddp-stat">
                    <div class="ic" style="background:linear-gradient(135deg,#C85A54,#A6322F);"><i class="bi bi-droplet-fill"></i></div>
                    <div><div class="num">{{ $totalUnits }}</div><div class="lbl">Units donated</div></div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="fddp-stat">
                    <div class="ic" style="background:linear-gradient(135deg,#5B8DD9,#2C5FA3);"><i class="bi bi-calendar-check"></i></div>
                    <div><div class="num">{{ count($donations) }}</div><div class="lbl">Total donations</div></div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="fddp-stat">
                    <div class="ic" style="background:linear-gradient(135deg,#6FBF8B,#2F7B4C);"><i class="bi bi-heart-fill"></i></div>
                    <div><div class="num">{{ $totalUnits * 3 }}</div><div class="lbl">Lives impacted (est.)</div></div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">

                <!-- Personal information -->
                <div class="fddp-panel mb-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <p class="fddp-panel-title"><i class="bi bi-person-fill"></i> Personal Information</p>
                        <button type="button" class="fddp-btn-edit-sm" id="fddpEditBtn2"><i class="bi bi-pencil-square"></i> Edit</button>
                    </div>
                    <div class="mt-2">
                        <div class="fddp-row"><span class="k"><i class="bi bi-person"></i> Full name</span><span class="v">{{ $user->name ?? '—' }}</span></div>
                        <div class="fddp-row"><span class="k"><i class="bi bi-envelope"></i> Email</span><span class="v">{{ $user->email ?? '—' }}</span></div>
                        <div class="fddp-row"><span class="k"><i class="bi bi-telephone"></i> Phone</span><span class="v">{{ $user->phone ?? '—' }}</span></div>
                        <div class="fddp-row"><span class="k"><i class="bi bi-geo-alt"></i> City</span><span class="v">{{ $user->city ?? '—' }}</span></div>
                        <div class="fddp-row"><span class="k"><i class="bi bi-droplet"></i> Blood type</span><span class="v" style="font-weight:800;color:#A6322F;">{{ $user->blood_type ?? 'A+' }}</span></div>
                    </div>
                </div>

                <!-- Donation history -->
                <div class="fddp-panel">
                    <p class="fddp-panel-title"><i class="bi bi-clock-history"></i> Donation History</p>
                    <div class="mt-3">
                        @forelse ($donations as $don)
                            @php $meta = $donationStatusMeta[$don['status']] ?? ['class' => 'fddp-status-scheduled', 'icon' => 'bi-calendar-check']; @endphp
                            <div class="fddp-don-card">
                                <div class="fddp-don-icon"><i class="bi bi-droplet-fill"></i></div>
                                <div class="fddp-don-body">
                                    <div class="id">{{ $don['type'] }} &middot; {{ $don['units'] }} unit(s)</div>
                                    <div class="meta">{{ $don['facility'] }} &middot; {{ $don['date'] }}</div>
                                </div>
                                <span class="fddp-status {{ $meta['class'] }}"><i class="bi {{ $meta['icon'] }}"></i> {{ $don['status'] }}</span>
                            </div>
                        @empty
                            <p class="text-secondary text-center py-3 mb-0">No donations yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-lg-5">

                <!-- Next eligibility -->
                <div class="fddp-panel mb-4">
                    <p class="fddp-panel-title"><i class="bi bi-check2-circle"></i> Donation Eligibility</p>
                    <div class="mt-3">
                        <div class="fddp-eligible">
                            <i class="bi bi-shield-check"></i>
                            <div>
                                <div style="font-weight:800;">Eligible to donate</div>
                                <div style="font-weight:500;font-size:.78rem;">Next donation available: Oct 24, 2026 (45 days after Aug 10)</div>
                            </div>
                        </div>
                        <p class="small text-secondary mt-3 mb-0">Eligibility is checked by the facility before every donation. Bring a valid ID on the day.</p>
                    </div>
                </div>

                <!-- Reminders -->
                <div class="fddp-reminders">
                    <p class="fddp-panel-title mb-0"><i class="bi bi-lightbulb-fill"></i> Important Reminders</p>
                    <ul>
                        <li>Drink plenty of water before donating</li>
                        <li>Get enough sleep and eat a healthy meal</li>
                        <li>Bring a valid ID during donations</li>
                        <li>You can donate again after 45 days</li>
                        <li>Avoid heavy lifting for the rest of the day</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit profile modal -->
    <div class="modal fade fddp-modal" id="fddpEditModal" tabindex="-1" aria-hidden="true" role="dialog" aria-labelledby="fddpEditTitle">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <p class="modal-title" id="fddpEditTitle"><i class="bi bi-pencil-square" style="color:#A6322F;"></i> Edit Profile</p>
                    <button type="button" class="btn-close" data-fddp-close aria-label="Close"></button>
                </div>
                {{-- TODO: point this at your profile update route, e.g. route('profile.update') --}}
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="fddp-field">
                            <label for="fddpName">Full name</label>
                            <input type="text" class="form-control" id="fddpName" name="name" value="{{ old('name', $user->name ?? '') }}">
                        </div>
                        <div class="fddp-field">
                            <label for="fddpEmail">Email</label>
                            <input type="email" class="form-control" id="fddpEmail" name="email" value="{{ old('email', $user->email ?? '') }}">
                        </div>
                        <div class="fddp-field">
                            <label for="fddpPhone">Phone</label>
                            <input type="text" class="form-control" id="fddpPhone" name="phone" value="{{ old('phone', $user->phone ?? '') }}">
                        </div>
                        <div class="fddp-field">
                            <label for="fddpCity">City</label>
                            <input type="text" class="form-control" id="fddpCity" name="city" value="{{ old('city', $user->city ?? '') }}">
                        </div>
                        <div class="fddp-field mb-0">
                            <label for="fddpBloodType">Blood type</label>
                            <select class="form-control" id="fddpBloodType" name="blood_type">
                                @foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bt)
                                    <option value="{{ $bt }}" @selected(($user->blood_type ?? 'A+') === $bt)>{{ $bt }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="fddp-btn-secondary" data-fddp-close>Cancel</button>
                        <button type="submit" class="fddp-btn-primary"><i class="bi bi-check-lg"></i> Save changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        (function () {
            const modalEl = document.getElementById('fddpEditModal');
            document.body.appendChild(modalEl); // avoids stacking-context problems inside the layout

            function openModal() {
                modalEl.classList.add('show');
                modalEl.style.display = 'block';
                modalEl.removeAttribute('aria-hidden');
                document.body.classList.add('modal-open');
                const backdrop = document.createElement('div');
                backdrop.className = 'modal-backdrop fade show';
                backdrop.id = 'fddpEditBackdrop';
                document.body.appendChild(backdrop);
            }

            function closeModal() {
                modalEl.classList.remove('show');
                modalEl.style.display = 'none';
                modalEl.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('modal-open');
                const b = document.getElementById('fddpEditBackdrop');
                if (b) b.remove();
            }

            document.getElementById('fddpEditBtn').addEventListener('click', openModal);
            document.getElementById('fddpEditBtn2').addEventListener('click', openModal);
            modalEl.querySelectorAll('[data-fddp-close]').forEach((btn) => btn.addEventListener('click', closeModal));
            modalEl.addEventListener('mousedown', (e) => { if (e.target === modalEl) closeModal(); });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && modalEl.classList.contains('show')) closeModal();
            });
        })();
    </script>
    @endpush
</x-landingPage.sidebar>