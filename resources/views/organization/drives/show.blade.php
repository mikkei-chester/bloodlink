<x-layouts.organization heading="Drive Details" subheading="Full details for this donation drive, with donations recorded as they come in">

    @php
        $statusMeta = [
            'upcoming' => ['Upcoming', 'ob-badge-amber'],
            'ongoing' => ['Ongoing', 'ob-badge-green'],
            'completed' => ['Completed', 'ob-badge-grey'],
            'cancelled' => ['Cancelled', 'ob-badge-red'],
        ];
        [$statusLabel, $statusClass] = $statusMeta[$drive->status] ?? ['Upcoming', 'ob-badge-amber'];

        $collected = collect($bloodTypes)->mapWithKeys(fn ($t) => [$t => (int) ($byType[$t] ?? 0)]);
        $maxByType = max(1, $collected->max());
        $canLog = $drive->status !== 'cancelled';
    @endphp

    <style>
        .ds-meta { display: flex; flex-wrap: wrap; gap: .15rem 1rem; color: var(--bl-muted); font-size: .84rem; margin-top: .15rem; }
        .ds-status-form { display: flex; gap: .4rem; align-items: center; }
        .ds-status-form select { width: auto; }
        .ds-delete { border: 0; background: none; color: #7A231D; font-size: .8rem; font-weight: 600; padding: 0; }
        .ds-delete:hover { text-decoration: underline; }

        /* Units by blood type: one hue, length carries the amount */
        .ds-row { display: flex; align-items: center; gap: .7rem; padding: .32rem 0; }
        .ds-track { flex: 1; height: 10px; background: var(--bl-track); border-radius: 4px; overflow: hidden; }
        .ds-fill { height: 100%; min-width: 2px; background: #A6322F; border-radius: 0 4px 4px 0; }
        .ds-num { width: 28px; text-align: right; font-weight: 700; font-size: .88rem; font-variant-numeric: tabular-nums; }

        .ds-modal .modal-content { border: 0; border-radius: 16px; }
        .ds-modal .modal-header { border-bottom: 1px solid var(--bl-neutral); padding: 1rem 1.25rem; }
        .ds-modal .modal-title { font-weight: 800; font-size: 1.05rem; }
        .ds-modal .modal-body { padding: 1.1rem 1.25rem 1.25rem; }
        .ds-row-link { border: 0; background: none; padding: 0; color: #7A231D; font-weight: 700; font-size: .82rem; white-space: nowrap; }
        .ds-row-link:hover { text-decoration: underline; }
    </style>

    <div class="ob">

        <a href="{{ route('organization.drives.index') }}" class="ob-back"><i class="ph ph-caret-left"></i> Back to donation drives</a>

        <div class="ob-head">
            <div class="me-auto" style="min-width:0;">
                <div class="ob-eyebrow">{{ $org->org_name }} &middot; Donation drive</div>
                <h1>{{ $drive->title }} <span class="ob-badge {{ $statusClass }} align-middle ms-1">{{ $statusLabel }}</span></h1>
                <div class="ds-meta">
                    <span><i class="ph ph-map-pin"></i> {{ $drive->city }}</span>
                    <span><i class="ph ph-calendar-blank"></i> {{ $drive->date->format('M j, Y') }}</span>
                    <span><i class="ph ph-clock"></i> {{ $drive->timeRange() }}</span>
                    @if ($drive->max_signups)
                        <span><i class="ph ph-users"></i> Limit of {{ $drive->max_signups }} sign-ups</span>
                    @endif
                </div>
            </div>

            <div class="text-end">
                <div class="d-flex gap-2 flex-wrap justify-content-end">
                    <form method="POST" action="{{ route('organization.drives.status', $drive) }}" class="ds-status-form">
                        @csrf
                        <select name="status" class="ob-input form-select" aria-label="Drive status">
                            @foreach ($statusMeta as $value => [$label])
                                <option value="{{ $value }}" @selected($drive->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="ob-btn">Update status</button>
                    </form>
                    @if ($canLog)
                        <a href="{{ route('organization.checkin') }}" class="ob-btn"><i class="ph ph-scan"></i> Check in by code</a>
                    @endif
                    <a href="{{ route('organization.exports.drive', $drive) }}" class="ob-btn"><i class="ph ph-file-csv"></i> Export CSV</a>
                    @if ($canLog)
                        <button type="button" class="ob-btn ob-btn-primary" data-bs-toggle="modal" data-bs-target="#logModal" id="openLogModal"><i class="ph ph-plus"></i> Log donation</button>
                    @endif
                </div>
                <form method="POST" action="{{ route('organization.drives.destroy', $drive) }}" class="mt-2" data-confirm="Delete this drive? This cannot be undone. Drives with donations or sign-ups cannot be deleted.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="ds-delete"><i class="ph ph-trash"></i> Delete drive</button>
                </form>
            </div>
        </div>

        @if ($drive->description)
            <p class="ob-muted" style="max-width: 60rem; font-size: .88rem;">{{ $drive->description }}</p>
        @endif

        @include('organization.partials.ui')

        <!-- What donors see: address, contact, target types, notes -->
        <details class="ob-panel mb-3" id="driveDetails" @if ($errors->hasAny(['address', 'contact_name', 'contact_phone', 'donor_notes', 'blood_types', 'blood_types.*', 'description'])) open @endif>
            <summary class="ob-panel-title" style="cursor:pointer;">
                <i class="ph ph-note-pencil"></i> Details donors see
                <span class="ob-muted fw-normal ms-2" style="font-size:.82rem;">
                    {{ $drive->address ?: 'No street address' }} &middot;
                    {{ $drive->bloodTypes->isNotEmpty() ? 'Asking for '.$drive->bloodTypes->pluck('blood_type')->join(', ') : 'Blood types from current stock' }}
                </span>
            </summary>
            <form method="POST" action="{{ route('organization.drives.details', $drive) }}" class="mt-3">
                @csrf
                @method('PATCH')
                <div class="mb-3">
                    <label class="ob-label" for="driveDescriptionEdit">Description <span class="ob-muted fw-normal">(optional)</span></label>
                    <textarea id="driveDescriptionEdit" name="description" class="ob-input form-control" rows="2" maxlength="2000">{{ old('description', $drive->description) }}</textarea>
                </div>
                @include('organization.partials.drive-detail-fields', ['drive' => $drive])
                <button type="submit" class="ob-btn ob-btn-primary"><i class="ph ph-check"></i> Save details</button>
            </form>
        </details>

        <!-- KPI tiles -->
        <div class="row g-3 mb-3">
            <div class="col-sm-6 col-xl-3">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#DCEEE0; color:#2E7D42;"><i class="ph ph-drop"></i></span>
                    <div>
                        <div class="ob-kpi-label">Units collected</div>
                        <div class="ob-kpi-value">{{ number_format($stats['unitsCollected']) }}</div>
                        <div class="ob-kpi-caption">From donors who attended</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#DCE9F7; color:#2C6BA6;"><i class="ph ph-user-check"></i></span>
                    <div>
                        <div class="ob-kpi-label">Donors attended</div>
                        <div class="ob-kpi-value">{{ number_format($stats['donorsAttended']) }}</div>
                        <div class="ob-kpi-caption">Donations logged as attended</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#FBE3E1; color:#A6322F;"><i class="ph ph-users"></i></span>
                    <div>
                        <div class="ob-kpi-label">Signed up</div>
                        <div class="ob-kpi-value">{{ number_format($signups->count()) }}@if ($drive->max_signups) <span style="font-size:1rem; font-weight:600; color:var(--bl-muted);">of {{ $drive->max_signups }}</span>@endif</div>
                        <div class="ob-kpi-caption">Members expecting to donate</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#FCF3D9; color:#8C5D00;"><i class="ph ph-user-minus"></i></span>
                    <div>
                        <div class="ob-kpi-label">No-shows</div>
                        <div class="ob-kpi-value">{{ number_format($stats['noShows']) }}</div>
                        <div class="ob-kpi-caption">Signed up or logged, did not attend</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <!-- Sign-ups -->
            <div class="col-lg-7">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="ph ph-user-list"></i> Signed up</p>
                        <span class="ob-muted">{{ $signups->count() }}{{ $drive->max_signups ? ' of ' . $drive->max_signups . ' places' : ' member' . ($signups->count() === 1 ? '' : 's') }}</span>
                    </div>
                    <div class="table-responsive">
                        <table class="ob-table">
                            <thead>
                                <tr>
                                    <th>Member</th>
                                    <th>Blood type</th>
                                    <th>Signed up</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($signups as $signup)
                                    @php $cardType = $signup->user?->donorProfile?->blood_type; @endphp
                                    <tr>
                                        <td style="font-weight:600;">{{ $signup->user->name ?? 'Deleted account' }}</td>
                                        <td>
                                            @if ($cardType)
                                                <span class="ob-bt">{{ $cardType }}</span>
                                            @else
                                                <span class="ob-muted">No donor card yet</span>
                                            @endif
                                        </td>
                                        <td class="ob-muted">{{ $signup->updated_at->toDisplay()->format('M j, g:i A') }}</td>
                                        <td>
                                            @if ($signup->outcome === 'attended')
                                                <span class="ob-badge ob-badge-green">Attended</span>
                                            @elseif ($signup->outcome === 'no_show')
                                                <span class="ob-badge ob-badge-red">No-show</span>
                                            @else
                                                <span class="ob-badge ob-badge-amber">Expected</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if ($signup->outcome === 'signed_up' && $signup->user && $canLog)
                                                <button type="button" class="ds-row-link js-log-signup" data-bs-toggle="modal" data-bs-target="#logModal"
                                                        data-donor-id="{{ $signup->user->id }}"
                                                        data-donor-name="{{ $signup->user->name }}"
                                                        data-blood-type="{{ $cardType }}">
                                                    Log donation
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center ob-muted py-4">No one has signed up for this drive yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Units by blood type -->
            <div class="col-lg-5">
                <div class="ob-panel h-100">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="ph ph-chart-bar"></i> Units collected by blood type</p>
                    </div>
                    @foreach ($bloodTypes as $type)
                        <div class="ds-row" title="{{ $type }}: {{ $collected[$type] }} unit{{ $collected[$type] === 1 ? '' : 's' }}">
                            <span class="ob-bt">{{ $type }}</span>
                            <div class="ds-track">
                                @if ($collected[$type] > 0)
                                    <div class="ds-fill" style="width: {{ round($collected[$type] / $maxByType * 100) }}%;"></div>
                                @endif
                            </div>
                            <span class="ds-num">{{ $collected[$type] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Recorded donations -->
        <div class="ob-panel">
            <div class="ob-panel-head">
                <p class="ob-panel-title"><i class="ph ph-notebook"></i> Recorded donations</p>
                <span class="ob-muted">{{ $stats['totalLogged'] }} entr{{ $stats['totalLogged'] === 1 ? 'y' : 'ies' }}</span>
            </div>
            <div class="table-responsive">
                <table class="ob-table">
                    <thead>
                        <tr>
                            <th>Donor</th>
                            <th>Blood type</th>
                            <th>Units</th>
                            <th>Attendance</th>
                            <th>Logged at</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($donations as $donation)
                            <tr>
                                <td style="font-weight:600;">
                                    @if ($donation->donor)
                                        {{ $donation->donor->name }}
                                    @elseif ($donation->walk_in_name)
                                        {{ $donation->walk_in_name }} <span class="ob-muted" style="font-weight:400;">(walk-in)</span>
                                    @else
                                        <span class="ob-muted" style="font-weight:400;">Walk-in</span>
                                    @endif
                                </td>
                                <td><span class="ob-bt">{{ $donation->blood_type }}</span></td>
                                <td>{{ $donation->units_donated }}</td>
                                <td>
                                    @if ($donation->attended)
                                        <span class="ob-badge ob-badge-green">Attended</span>
                                    @else
                                        <span class="ob-badge ob-badge-red">No-show</span>
                                    @endif
                                </td>
                                <td class="ob-muted">{{ $donation->created_at->toDisplay()->format('M j, g:i A') }}</td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('organization.drives.donations.destroy', [$drive, $donation]) }}" class="d-inline" data-confirm="Remove this donation record? Stock will be adjusted if it was attended.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="ds-row-link" title="Remove this donation record">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center ob-muted py-4">No donations recorded for this drive yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ===== Log a donation ===== -->
        @if ($canLog)
            <div class="modal fade ds-modal" id="logModal" tabindex="-1" aria-labelledby="logModalTitle" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2 class="modal-title" id="logModalTitle">Log a donation</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <form method="POST" action="{{ route('organization.drives.log', $drive) }}" id="logDonationForm">
                                @csrf
                                <x-submit-once />
                                <div class="mb-3 position-relative">
                                    <label class="ob-label" for="donorSearchInput">Donor</label>
                                    <input type="text" id="donorSearchInput" class="ob-input form-control" placeholder="Search by name, or the exact email the donor gives you" autocomplete="off">
                                    <input type="hidden" name="donor_id" id="donorIdField" value="{{ old('donor_id') }}">
                                    <div id="donorResults" class="list-group position-absolute w-100" style="z-index: 10; display:none;"></div>
                                    <div id="donorSelected" class="small text-success mt-1" style="display:none;"></div>
                                    <div class="ob-hint">Leave blank for a walk-in with no BloodLink account.</div>
                                </div>
                                <div class="mb-3">
                                    <label class="ob-label" for="walkInName">Walk-in name (only if no donor is selected)</label>
                                    <input type="text" id="walkInName" name="walk_in_name" value="{{ old('walk_in_name') }}" class="ob-input form-control" placeholder="e.g. Maria Santos">
                                </div>
                                <div class="row g-3 mb-3">
                                    <div class="col-7">
                                        <label class="ob-label" for="logBloodType">Blood type</label>
                                        <select id="logBloodType" name="blood_type" class="ob-input form-select" required>
                                            @foreach ($bloodTypes as $type)
                                                <option value="{{ $type }}" @selected(old('blood_type') === $type)>{{ $type }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-5">
                                        <span class="ob-label d-block">Bags</span>
                                        <div class="ob-input form-control" style="background:var(--bl-hover);" aria-label="One bag per donation">1 bag</div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="ob-label" for="logAttended">Attendance</label>
                                    <select id="logAttended" name="attended" class="ob-input form-select">
                                        <option value="1" @selected(old('attended', '1') == '1')>Attended, donation completed</option>
                                        <option value="0" @selected(old('attended') === '0')>No-show, did not attend</option>
                                    </select>
                                </div>
                                <button type="submit" class="ob-btn ob-btn-primary w-100"><i class="ph ph-plus"></i> Log donation</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endif

    </div>

    @push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        document.addEventListener('DOMContentLoaded', function () {
            const input = document.getElementById('donorSearchInput');
            if (!input) return; // cancelled drives have no log form

            const hiddenField = document.getElementById('donorIdField');
            const results = document.getElementById('donorResults');
            const selectedLabel = document.getElementById('donorSelected');
            const typeSelect = document.getElementById('logBloodType');
            let debounce;

            function selectDonor(id, name) {
                hiddenField.value = id;
                input.value = name;
                selectedLabel.textContent = `Selected: ${name}`;
                selectedLabel.style.display = 'block';
                results.style.display = 'none';
            }

            function clearDonor() {
                hiddenField.value = '';
                input.value = '';
                selectedLabel.style.display = 'none';
            }

            input.addEventListener('input', function () {
                hiddenField.value = ''; // typing again clears any previous selection
                selectedLabel.style.display = 'none';
                clearTimeout(debounce);

                const q = input.value.trim();
                if (q.length < 2) {
                    results.style.display = 'none';
                    return;
                }
                window.blSearchNote(results, 'Searching…');

                debounce = setTimeout(() => {
                    fetch(`{{ route('organization.donors.search') }}?q=${encodeURIComponent(q)}`)
                        .then((res) => { if (!res.ok) throw new Error(res.status); return res.json(); })
                        .then((donors) => {
                            // A late answer for older text is dropped.
                            if (input.value.trim() !== q) return;
                            if (donors.length === 0) {
                                window.blSearchNote(results, 'No member matches.');
                                return;
                            }
                            results.replaceChildren();
                            donors.forEach((donor) => {
                                const item = document.createElement('button');
                                item.type = 'button';
                                item.className = 'list-group-item list-group-item-action';
                                item.textContent = `${donor.display} · ${donor.city || 'City not set'}`;
                                item.addEventListener('click', () => selectDonor(donor.id, donor.name));
                                results.appendChild(item);
                            });
                            results.style.display = 'block';
                        })
                        .catch(() => {
                            if (input.value.trim() === q) window.blSearchNote(results, 'Couldn\'t search right now. Try again.', true);
                        });
                }, 300);
            });

            // The header button opens an empty form; "Log donation" on a sign-up fills it with that member.
            document.getElementById('openLogModal').addEventListener('click', clearDonor);

            document.querySelectorAll('.js-log-signup').forEach((btn) => {
                btn.addEventListener('click', () => {
                    selectDonor(btn.dataset.donorId, btn.dataset.donorName);
                    if (btn.dataset.bloodType) typeSelect.value = btn.dataset.bloodType;
                });
            });

            // Close the dropdown if clicking elsewhere
            document.addEventListener('click', (e) => {
                if (!results.contains(e.target) && e.target !== input) {
                    results.style.display = 'none';
                }
            });

            // A form that came back with errors reopens in its pop-up.
            @if ($errors->any())
                if (hiddenField.value) {
                    selectedLabel.textContent = 'The donor you picked is still selected. Search again to change.';
                    selectedLabel.style.display = 'block';
                }
                window.addEventListener('load', () => {
                    const modalButton = document.createElement('button');
                    modalButton.setAttribute('data-bs-toggle', 'modal');
                    modalButton.setAttribute('data-bs-target', '#logModal');
                    modalButton.hidden = true;
                    document.body.appendChild(modalButton);
                    modalButton.click();
                });
            @endif
        });
    </script>
    @endpush

</x-layouts.organization>
