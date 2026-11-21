<x-layouts.member heading="Open Blood Requests" subheading="People who need blood right now. Tell the blood bank you can help.">

    @php
        $urgencyMeta = [
            'critical' => ['Critical', 'ob-badge-red', 'bi-exclamation-octagon-fill'],
            'medium' => ['Medium', 'ob-badge-amber', 'bi-exclamation-triangle-fill'],
            'low' => ['Low', 'ob-badge-grey', 'bi-info-circle-fill'],
            // The blood bank has not set a priority yet.
            'review' => ['Being reviewed', 'ob-badge-grey', 'bi-hourglass-split'],
        ];
        $responseMeta = [
            'interested' => ['You offered to help', 'ob-badge-amber', 'The blood bank will confirm with you.'],
            'confirmed' => ['Confirmed by the blood bank', 'ob-badge-green', 'They are expecting you. Bring a valid ID.'],
            'declined' => ['Not needed this time', 'ob-badge-grey', 'Thank you for offering.'],
        ];

        $matchCount = $requests->filter(fn ($r) => in_array($r->blood_type_needed, $matchTypes))->count();
        $cardStatus = $donorProfile->verification_status ?? null;
    @endphp

    <style>
        .hr-card { display: flex; flex-direction: column; height: 100%; background: #fff; border: 1px solid var(--bl-border); border-radius: 14px; padding: 1rem 1.1rem; }
        .hr-card.match { border-color: #BFE0C8; }
        .hr-top { display: flex; align-items: center; gap: .75rem; margin-bottom: .7rem; }
        .hr-units { font-weight: 700; font-size: .95rem; line-height: 1.2; }
        .hr-lines { display: flex; flex-direction: column; gap: .2rem; font-size: .84rem; color: var(--bl-text-2); margin-bottom: .8rem; }
        .hr-lines i { color: var(--bl-faint); width: 1.1rem; text-align: center; }
        .hr-urgent { color: #7A231D; font-weight: 700; }
        .hr-note { font-size: .78rem; color: var(--bl-muted); margin-top: .35rem; }
    </style>

    <div class="ob">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">Donate</div>
                <h1>Help a request</h1>
                <p class="ob-head-sub">
                    {{ $requests->count() }} open request{{ $requests->count() === 1 ? '' : 's' }} from other people{{ $donorProfile ? ', the ones your ' . $donorProfile->blood_type . ' blood can help first' : ', most urgent first' }}.
                    Offer to help and the blood bank handling it will confirm with you. Requesters are never named.
                </p>
            </div>
            @if ($ownCount > 0)
                <a href="{{ route('ui.my-requests') }}" class="ob-btn"><i class="ph ph-list-checks"></i> Your {{ $ownCount }} open request{{ $ownCount === 1 ? '' : 's' }}</a>
            @endif
        </div>

        @include('member.partials.ui')

        @if (! $donorProfile)
            <div class="ob-alert ob-alert-warning align-items-center">
                <i class="ph ph-identification-card"></i>
                <span class="me-auto">You need a donor card before you can offer to help. It takes a minute to submit.</span>
                <a href="{{ route('donors.create') }}" class="ob-btn ob-btn-sm ob-btn-primary">Become a donor</a>
            </div>
        @elseif ($cardStatus === 'pending')
            <div class="ob-alert ob-alert-warning"><i class="ph ph-hourglass-medium"></i> <span>Your donor card is waiting for review. You can already offer to help while it is checked.</span></div>
        @endif

        @if ($requests->isNotEmpty())
            <div class="mb-tabs mb-3" id="hrTabs">
                <button type="button" class="mb-tab active" data-filter="all">All <span class="cnt">{{ $requests->count() }}</span></button>
                @if ($donorProfile)
                    <button type="button" class="mb-tab" data-filter="match"><i class="ph ph-drop"></i> Matches my {{ $donorProfile->blood_type }} <span class="cnt">{{ $matchCount }}</span></button>
                @endif
                <button type="button" class="mb-tab" data-filter="critical">Critical <span class="cnt">{{ $requests->filter(fn ($r) => $r->effective_urgency === 'critical')->count() }}</span></button>
                <button type="button" class="mb-tab" data-filter="mine">I offered <span class="cnt">{{ $myResponses->count() }}</span></button>
            </div>
        @endif

        <div class="row g-3" id="hrList">
            @forelse ($requests as $bloodRequest)
                @php
                    $urgencyKey = $bloodRequest->effective_urgency ?? 'review';
                    [$urgencyLabel, $urgencyClass, $urgencyIcon] = $urgencyMeta[$urgencyKey];
                    $myResponse = $myResponses[$bloodRequest->id] ?? null;
                    $donated = in_array($bloodRequest->id, $donatedTo);
                    $isMatch = in_array($bloodRequest->blood_type_needed, $matchTypes);
                    $daysLeft = $bloodRequest->expires_at
                        ? (int) floor(now()->localDate()->diffInDays($bloodRequest->expires_at->copy()->startOfDay(), false))
                        : null;
                @endphp
                <div class="col-md-6 col-xl-4" data-match="{{ $isMatch ? 1 : 0 }}" data-urgency="{{ $urgencyKey }}" data-mine="{{ $myResponse || $donated ? 1 : 0 }}">
                    <div class="hr-card {{ $isMatch ? 'match' : '' }}">
                        <div class="hr-top">
                            <span class="mb-bt-lg">{{ $bloodRequest->blood_type_needed }}</span>
                            <div class="me-auto">
                                <div class="hr-units">{{ $bloodRequest->units_needed }} bag{{ $bloodRequest->units_needed === 1 ? '' : 's' }} needed</div>
                                @if ($isMatch)
                                    <div style="font-size:.78rem; font-weight:700; color:#1F5C36;"><i class="ph-fill ph-check-circle"></i> Your type can help</div>
                                @endif
                            </div>
                            <span class="ob-badge {{ $urgencyClass }}"><i class="{{ \App\Support\Icons::classes($urgencyIcon) }}"></i> {{ $urgencyLabel }}</span>
                        </div>

                        <div class="hr-lines">
                            <div><i class="ph ph-hospital"></i> {{ $bloodRequest->hospital_location }}, {{ $bloodRequest->city }}</div>
                            <div><i class="ph ph-buildings"></i> Handled by {{ $bloodRequest->organization->org_name ?? 'a blood bank' }}</div>
                            <div>
                                <i class="ph ph-calendar-dots"></i>
                                @if ($bloodRequest->expires_at)
                                    Needed by {{ $bloodRequest->expires_at->format('M j, Y') }}
                                    <span class="{{ $daysLeft <= 3 ? 'hr-urgent' : 'ob-muted' }}">
                                        ({{ $daysLeft > 0 ? $daysLeft . ' day' . ($daysLeft === 1 ? '' : 's') . ' left' : ($daysLeft === 0 ? 'today' : 'overdue') }})
                                    </span>
                                @else
                                    No deadline set
                                @endif
                            </div>
                        </div>

                        <div class="mt-auto">
                            @if ($donated)
                                <span class="ob-badge ob-badge-green"><i class="ph-fill ph-check-circle"></i> You donated for this request</span>
                                <div class="hr-note">Thank you. It is in your donation history.</div>
                            @elseif ($myResponse)
                                @php [$respLabel, $respClass, $respNote] = $responseMeta[$myResponse->status]; @endphp
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="ob-badge {{ $respClass }}">{{ $respLabel }}</span>
                                    @if ($myResponse->status !== 'declined')
                                        <form method="POST" action="{{ route('requests.withdraw', $bloodRequest) }}" class="ms-auto">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="ob-btn ob-btn-sm">Withdraw offer</button>
                                        </form>
                                    @endif
                                </div>
                                <div class="hr-note">{{ $respNote }}</div>
                            @elseif ($donorProfile && $isMatch)
                                <form method="POST" action="{{ route('requests.respond', $bloodRequest) }}">
                                    @csrf
                                    <button type="submit" class="ob-btn ob-btn-primary w-100"><i class="ph ph-heart"></i> I can help</button>
                                </form>
                            @elseif ($donorProfile)
                                <button type="button" class="ob-btn w-100" disabled style="opacity:.7; cursor:not-allowed;"><i class="ph ph-prohibit"></i> Not a match for your {{ $donorProfile->blood_type }}</button>
                                <div class="hr-note">This patient can receive from {{ implode(', ', \App\Support\BloodCompatibility::donorsFor($bloodRequest->blood_type_needed)) }}.</div>
                            @else
                                <a href="{{ route('donors.create') }}" class="ob-btn w-100">Become a donor to help</a>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="ob-panel mb-empty">
                        <i class="ph ph-heart"></i>
                        <div class="t">No open requests from other people right now</div>
                        <div>Check back soon, or <a href="{{ route('ui.findDonationDrive') }}" class="ob-link">find a donation drive</a> to give at.</div>
                    </div>
                </div>
            @endforelse
        </div>

        <div class="ob-panel mb-empty mt-3" id="hrEmpty" style="display:none;">
            <i class="ph ph-funnel"></i>
            <div class="t">Nothing in this view</div>
            <div>Switch back to All to see every open request.</div>
        </div>

    </div>

    @push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        (function () {
            const tabs = document.querySelectorAll('#hrTabs .mb-tab');
            const cards = Array.from(document.querySelectorAll('#hrList > [data-urgency]'));
            const emptyMsg = document.getElementById('hrEmpty');

            tabs.forEach((tab) => {
                tab.addEventListener('click', () => {
                    tabs.forEach((t) => t.classList.toggle('active', t === tab));

                    const filter = tab.dataset.filter;
                    let visible = 0;
                    cards.forEach((card) => {
                        const show = filter === 'all'
                            || (filter === 'match' && card.dataset.match === '1')
                            || (filter === 'critical' && card.dataset.urgency === 'critical')
                            || (filter === 'mine' && card.dataset.mine === '1');
                        card.style.display = show ? '' : 'none';
                        if (show) visible++;
                    });
                    emptyMsg.style.display = visible === 0 ? '' : 'none';
                });
            });
        })();
    </script>
    @endpush
</x-layouts.member>
