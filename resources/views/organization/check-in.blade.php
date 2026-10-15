<x-landingPage.orgSidebar heading="Drive Check-in" subheading="Scan or type a donor's check-in code to log their donation">

    <style>
        .ci-search { display: flex; gap: .5rem; flex-wrap: wrap; }
        .ci-search input { flex: 1 1 220px; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; letter-spacing: .08em; text-transform: uppercase; }
        .ci-who { display: flex; gap: 1rem; align-items: center; }
        .ci-avatar { width: 64px; height: 64px; border-radius: 50%; background: var(--bl-crimson); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: 800; flex-shrink: 0; object-fit: cover; }
        .mb-empty { text-align: center; padding: 2.25rem 1rem; color: var(--bl-muted); }
        .mb-empty i { font-size: 1.8rem; color: #C9C2BB; }
        .mb-empty .t { font-weight: 700; color: var(--bl-text); margin-top: .5rem; }
        .ci-drive { display: flex; gap: .75rem; align-items: center; flex-wrap: wrap; padding: .8rem 0; border-top: 1px solid var(--bl-border); }
    </style>

    <div class="ob">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">{{ $org->org_name }} &middot; {{ now()->toDisplay()->format('l, F j') }}</div>
                <h1>Drive check-in</h1>
                <p class="ob-head-sub">Scan the QR code on a donor's card with your phone camera, or type the code below.</p>
            </div>
        </div>

        @include('organization.partials.ui')

        <div class="row g-3">
            <div class="col-lg-5">
                <div class="ob-panel">
                    <p class="ob-panel-title mb-2"><i class="bi bi-qr-code-scan"></i> Find a donor</p>
                    <form method="GET" action="{{ route('organization.checkin') }}" class="ci-search">
                        <input type="text" name="code" value="{{ $code }}" class="ob-input form-control" placeholder="e.g. ABCDE-FGH23" aria-label="Check-in code" autocomplete="off" autofocus>
                        <button type="submit" class="ob-btn ob-btn-primary"><i class="bi bi-search"></i> Find</button>
                    </form>
                    <p class="ob-muted mt-2 mb-0">The code is on the member's donor card and on the page of any drive they signed up for. Dashes and spaces do not matter.</p>
                </div>
            </div>

            <div class="col-lg-7">
                @if ($code !== '' && ! $member)
                    <div class="ob-panel">
                        <div class="mb-empty">
                            <i class="bi bi-person-x"></i>
                            <div class="t">No donor has that code</div>
                            <div>Check the code and try again, or log them as a walk-in from the drive page.</div>
                        </div>
                    </div>
                @elseif ($member)
                    @php $card = $member->donorProfile; @endphp
                    <div class="ob-panel">
                        <div class="ci-who mb-3">
                            <x-avatar :user="$member" class="ci-avatar" />
                            <div class="me-auto">
                                <div style="font-weight:800; font-size:1.15rem;">{{ $member->name }}</div>
                                <div class="ob-muted">{{ $member->city ?: 'City not set' }}{{ $member->phone ? ' · ' . $member->phone : '' }}</div>
                                <div class="d-flex gap-2 flex-wrap mt-1">
                                    @if ($card)
                                        <span class="ob-badge ob-badge-red"><i class="bi bi-droplet-fill"></i> {{ $card->blood_type }}</span>
                                        <span class="ob-badge {{ ['approved' => 'ob-badge-green', 'pending' => 'ob-badge-amber', 'rejected' => 'ob-badge-grey'][$card->verification_status] ?? 'ob-badge-grey' }}">
                                            Donor card {{ ['approved' => 'verified', 'pending' => 'pending', 'rejected' => 'not approved'][$card->verification_status] ?? $card->verification_status }}
                                        </span>
                                    @else
                                        <span class="ob-badge ob-badge-grey">No donor card yet</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if ($nextEligible && ! $nextEligible['ready'])
                            <div class="ob-alert ob-alert-warning mb-3"><i class="bi bi-exclamation-triangle-fill"></i>
                                <span>Last donated less than {{ config('blood.donation_interval_months') }} months ago. They can give again on {{ $nextEligible['date'] }}. Your staff still make the final check.</span>
                            </div>
                        @else
                            <p class="ob-muted mb-2">{{ $nextEligible ? 'Eligible by date: their last donation was over ' . config('blood.donation_interval_months') . ' months ago.' : 'No donation on record.' }} Your staff still screen every donor.</p>
                        @endif

                        <p class="ob-panel-title mb-1"><i class="bi bi-calendar-heart"></i> Today's drives</p>
                        @forelse ($drives as $drive)
                            <div class="ci-drive">
                                <div class="me-auto">
                                    <div style="font-weight:700;">{{ $drive->title }}</div>
                                    <div class="ob-muted">{{ $drive->timeRange() }}{{ in_array($drive->id, $signedUpFor) ? ' · signed up' : '' }}</div>
                                </div>
                                @if (in_array($drive->id, $loggedAt))
                                    <span class="ob-badge ob-badge-green"><i class="bi bi-check-lg"></i> Donation logged</span>
                                @else
                                    <form method="POST" action="{{ route('organization.drives.log', $drive) }}" class="d-flex gap-2 align-items-center">
                                        @csrf
                                        <input type="hidden" name="donor_id" value="{{ $member->id }}">
                                        <input type="hidden" name="attended" value="1">
                                        @if ($card)
                                            <input type="hidden" name="blood_type" value="{{ $card->blood_type }}">
                                        @else
                                            <select name="blood_type" class="ob-input form-select" style="width:auto;" required aria-label="Blood type">
                                                <option value="">Blood type</option>
                                                @foreach ($bloodTypes as $type)
                                                    <option value="{{ $type }}">{{ $type }}</option>
                                                @endforeach
                                            </select>
                                        @endif
                                        <button type="submit" class="ob-btn ob-btn-primary"><i class="bi bi-droplet-half"></i> Log 1 bag</button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <p class="ob-muted mb-0">You have no drive running today. Bags given at the blood bank itself go through Record intake on the stock page.</p>
                        @endforelse
                    </div>
                @else
                    <div class="ob-panel">
                        <div class="mb-empty">
                            <i class="bi bi-qr-code"></i>
                            <div class="t">Scan a donor's code</div>
                            <div>Their name, blood type and whether they can give will appear here, with a button to log their donation at today's drive.</div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

</x-landingPage.orgSidebar>
