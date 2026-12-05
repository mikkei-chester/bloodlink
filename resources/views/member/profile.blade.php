<x-layouts.member heading="Donor's Profile" subheading="View and manage your personal information and donation details">

    {{-- Data is provided by DonorPageController::profile --}}

    @php
        $count = count($donations);
        $cardStatus = $donorProfile->verification_status ?? null;
        $cardBadge = [
            'approved' => ['Verified donor', 'ob-badge-green', 'bi-patch-check-fill'],
            'pending' => ['Donor card pending', 'ob-badge-amber', 'bi-hourglass-split'],
            'rejected' => ['Donor card not approved', 'ob-badge-red', 'bi-x-circle-fill'],
        ][$cardStatus] ?? null;
    @endphp

    <style>
        /* The picture already sits beside the name above, so the card below shows only its buttons */
        .pf-page .av-preview { display: none; }
        .pf-avatar { width: 60px; height: 60px; border-radius: 50%; flex-shrink: 0; background: #7A231D; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: 800; }
        .pf-tips { list-style: none; margin: 0; padding: 0; }
        .pf-tips li { display: flex; gap: .55rem; font-size: .84rem; color: var(--bl-text-2); padding: .28rem 0; }
        .pf-tips i { color: #7A231D; width: 1.1rem; text-align: center; flex-shrink: 0; margin-top: .1rem; }

        /* On a desktop-sized window the page fits one screen; a long donation list scrolls inside its panel. */
        @media (min-width: 992px) and (min-height: 640px) {
            .pf-page { height: calc(100vh - 4rem); display: flex; flex-direction: column; }
            .pf-main { flex: 1; min-height: 0; }
            .pf-main > [class*="col-"] { display: flex; flex-direction: column; min-height: 0; height: 100%; }
            .pf-main .ob-panel { flex: 1; min-height: 0; display: flex; flex-direction: column; }
            .pf-scroll { flex: 1; min-height: 0; overflow-y: auto; }
        }
    </style>

    <div class="ob pf-page">

        <div class="ob-head">
            <x-avatar :user="$user" class="pf-avatar" />
            <div class="me-auto" style="min-width:0;">
                <div class="ob-eyebrow">Your profile</div>
                <h1>{{ $user->name }}</h1>
                <div class="d-flex gap-2 flex-wrap mt-1">
                    @if ($donorProfile)
                        <span class="ob-badge ob-badge-red"><i class="ph ph-drop"></i> Blood type {{ $donorProfile->blood_type }}</span>
                    @endif
                    @if ($cardBadge)
                        <span class="ob-badge {{ $cardBadge[1] }}"><i class="{{ \App\Support\Icons::classes($cardBadge[2]) }}"></i> {{ $cardBadge[0] }}</span>
                    @else
                        <span class="ob-badge ob-badge-grey"><i class="ph ph-user"></i> Member, no donor card yet</span>
                    @endif
                </div>
            </div>
            @if ($donorProfile)
                <a href="{{ route('donors.show', $donorProfile) }}" class="ob-btn"><i class="ph ph-identification-card"></i> Donor card</a>
            @else
                <a href="{{ route('donors.create') }}" class="ob-btn"><i class="ph ph-user-plus"></i> Become a donor</a>
            @endif
            <button type="button" class="ob-btn ob-btn-primary" data-bs-toggle="modal" data-bs-target="#pfEditModal" id="pfEditBtn"><i class="ph ph-note-pencil"></i> Edit profile</button>
        </div>

        @if (in_array(session('status'), ['profile-updated', 'avatar-updated', 'avatar-removed']))
            <div class="ob-alert ob-alert-success"><i class="ph-fill ph-check-circle"></i> <span>{{ ['profile-updated' => 'Your profile was updated.', 'avatar-updated' => 'Your profile picture was updated.', 'avatar-removed' => 'Your profile picture was removed.'][session('status')] }}</span></div>
        @endif

        @include('member.partials.ui')

        <!-- Summary -->
        <div class="row g-3 mb-3">
            <div class="col-sm-6 col-xl-3">
                <a href="{{ route('ui.donation-history') }}" class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#FBE3E1; color:#A6322F;"><i class="ph ph-drop"></i></span>
                    <div>
                        <div class="ob-kpi-label">Donations</div>
                        <div class="ob-kpi-value">{{ number_format($count) }}</div>
                        <div class="ob-kpi-caption">Recorded by blood banks</div>
                    </div>
                </a>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:var(--bl-neutral); color:var(--bl-text-2);"><i class="ph ph-package"></i></span>
                    <div>
                        <div class="ob-kpi-label">Bags given</div>
                        <div class="ob-kpi-value">{{ number_format($totalUnits) }}</div>
                        <div class="ob-kpi-caption">Across all your donations</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:var(--bl-crimson-tint); color:var(--bl-crimson-accent);"><i class="ph ph-users"></i></span>
                    <div>
                        <div class="ob-kpi-label">People helped</div>
                        <div class="ob-kpi-value">{{ $count > 0 ? 'Up to ' . number_format($count * 3) : '0' }}</div>
                        <div class="ob-kpi-caption">One donation can help up to 3 people</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#DCEEE0; color:#2E7D42;"><i class="ph ph-calendar-check"></i></span>
                    <div>
                        <div class="ob-kpi-label">You can donate</div>
                        @if (! $nextEligible)
                            <div class="ob-kpi-value" style="font-size:1.2rem; line-height:1.6;">Any time</div>
                            <div class="ob-kpi-caption">No donation on record yet</div>
                        @elseif ($nextEligible['ready'])
                            <div class="ob-kpi-value" style="font-size:1.2rem; line-height:1.6;">Now</div>
                            <div class="ob-kpi-caption">It has been over {{ config('blood.donation_interval_months') }} months</div>
                        @else
                            <div class="ob-kpi-value" style="font-size:1.2rem; line-height:1.6;">{{ $nextEligible['date'] }}</div>
                            <div class="ob-kpi-caption">In {{ $nextEligible['days'] }} day{{ $nextEligible['days'] === 1 ? '' : 's' }}, {{ config('blood.donation_interval_months') }} months after your last</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 pf-main">
            <!-- Personal information -->
            <div class="col-lg-4">
                <div class="ob-panel">
                    <p class="ob-panel-title mb-2"><i class="ph ph-user-list"></i> Personal information</p>
                    <div class="pf-scroll">
                    @include('profile.partials.avatar-form')
                    <hr class="my-2" style="border-color:var(--bl-border);">
                    <div class="mb-kv"><span class="k"><i class="ph ph-user"></i> Full name</span><span class="v">{{ $user->name }}</span></div>
                    <div class="mb-kv"><span class="k"><i class="ph ph-envelope-simple"></i> Email</span><span class="v">{{ $user->email }}</span></div>
                    <div class="mb-kv"><span class="k"><i class="ph ph-phone"></i> Phone</span><span class="v">{{ $user->phone ?: 'Not set' }}</span></div>
                    <div class="mb-kv"><span class="k"><i class="ph ph-map-pin"></i> City</span><span class="v">{{ $user->city ?: 'Not set' }}</span></div>
                    <div class="mb-kv"><span class="k"><i class="ph ph-drop"></i> Blood type</span><span class="v">{{ $donorProfile->blood_type ?? 'Not on record' }}</span></div>
                    <div class="mb-kv"><span class="k"><i class="ph ph-calendar-plus"></i> Joined</span><span class="v">{{ $user->created_at->toDisplay()->format('M j, Y') }}</span></div>
                    @if (! $user->phone || ! $user->city)
                        <p class="ob-muted mt-2 mb-0"><i class="ph ph-info"></i> Add your phone and city so a blood bank can reach you.</p>
                    @endif
                    </div>
                </div>
            </div>

            <!-- Donations -->
            <div class="col-lg-4">
                <div class="ob-panel">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="ph ph-clock-counter-clockwise"></i> Your donations</p>
                        <a href="{{ route('ui.donation-history') }}" class="ob-link">Full history</a>
                    </div>
                    <div class="pf-scroll">
                        @forelse ($donations as $don)
                            <div class="mb-row">
                                <span class="ob-bt">{{ $don['type'] }}</span>
                                <div class="me-auto" style="min-width:0;">
                                    <div class="mb-row-title text-truncate" style="font-size:.86rem;">{{ $don['drive'] }}</div>
                                    <div class="ob-muted text-truncate">{{ $don['org'] }} &middot; {{ $don['date'] }}</div>
                                </div>
                                <span class="ob-muted" style="white-space:nowrap;">{{ $don['units'] }} bag{{ $don['units'] === 1 ? '' : 's' }}</span>
                            </div>
                        @empty
                            <div class="mb-empty">
                                <i class="ph ph-drop"></i>
                                <div class="t">No donations yet</div>
                                <div class="mb-2">They appear here once a blood bank records them.</div>
                                <a href="{{ route('ui.findDonationDrive') }}" class="ob-btn ob-btn-sm">Find a drive</a>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Reminders -->
            <div class="col-lg-4">
                <div class="ob-panel">
                    <p class="ob-panel-title mb-2"><i class="ph ph-lightbulb"></i> Before and after you donate</p>
                    <ul class="pf-tips">
                        <li><i class="ph ph-beer-bottle"></i> Drink plenty of water beforehand.</li>
                        <li><i class="ph ph-moon-stars"></i> Sleep well and eat a healthy meal.</li>
                        <li><i class="ph ph-identification-card"></i> Bring a valid ID on the day.</li>
                        <li><i class="ph ph-calendar-check"></i> Wait {{ config('blood.donation_interval_months') }} months before donating again.</li>
                        <li><i class="ph ph-bandaids"></i> Avoid heavy lifting for the rest of the day.</li>
                    </ul>
                    <p class="ob-muted mt-2 mb-0">The blood bank checks whether you can donate before every donation.</p>
                </div>
            </div>
        </div>

    </div>

    <!-- Edit profile -->
    <div class="modal fade mb-modal" id="pfEditModal" tabindex="-1" aria-labelledby="pfEditTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('profile.update') }}" class="modal-content">
                @csrf
                @method('PATCH')
                <div class="modal-header">
                    <h2 class="modal-title" id="pfEditTitle"><i class="ph ph-note-pencil"></i> Edit profile</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="ob-label" for="pfName">Full name</label>
                        <input type="text" class="ob-input form-control" id="pfName" name="name" value="{{ old('name', $user->name) }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="ob-label" for="pfEmail">Email</label>
                        <input type="email" class="ob-input form-control" id="pfEmail" name="email" value="{{ old('email', $user->email) }}" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="ob-label" for="pfPhone">Phone</label>
                            <input type="text" class="ob-input form-control" id="pfPhone" name="phone" value="{{ old('phone', $user->phone) }}">
                        </div>
                        <div class="col-6">
                            <label class="ob-label" for="pfCity">City</label>
                            <input type="text" class="ob-input form-control" id="pfCity" name="city" value="{{ old('city', $user->city) }}" list="ph-places" autocomplete="address-level2">
                            @include('partials.place-options')
                        </div>
                    </div>
                    <p class="ob-muted mb-0">Your blood type comes from your donor card and is confirmed by the blood bank, so it cannot be changed here.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="ob-btn" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="ob-btn ob-btn-primary"><i class="ph ph-check"></i> Save changes</button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        (function () {
            document.body.appendChild(document.getElementById('pfEditModal')); // keeps it above the page layout

            // A form that came back with errors reopens.
            @if ($errors->any() && ! $errors->has('avatar'))
                window.addEventListener('load', () => document.getElementById('pfEditBtn').click());
            @endif
        })();
    </script>
    @endpush
</x-layouts.member>
