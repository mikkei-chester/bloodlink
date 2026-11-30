<x-layouts.admin :heading="'Request #'.$bloodRequest->id" subheading="Blood request detail">

    @php
        $statusBadges = [
            'open' => ['Pending', 'ob-badge-amber'],
            'awaiting_stock' => ['Awaiting stock', 'ob-badge-blue'],
            'fulfilled' => ['Fulfilled', 'ob-badge-green'],
            'expired' => ['Expired', 'ob-badge-grey'],
            'cancelled' => ['Cancelled', 'ob-badge-grey'],
        ];
        [$statusLabel, $statusClass] = $statusBadges[$bloodRequest->status] ?? [ucfirst($bloodRequest->status), 'ob-badge-grey'];
        $when = fn ($at) => $at ? $at->toDisplay()->format('M j, Y · g:i A') : null;
        $org = $bloodRequest->organization;
    @endphp

    <style>
        .rq-row { display: flex; justify-content: space-between; gap: 1rem; padding: .55rem 0; border-bottom: 1px solid var(--bl-divider); font-size: .88rem; }
        .rq-row:last-child { border-bottom: 0; }
        .rq-row .k { color: var(--bl-muted); }
        .rq-row .v { font-weight: 600; text-align: right; overflow-wrap: anywhere; }
    </style>

    <div class="ob" style="max-width: 72rem; margin: 0 auto;">

        <a href="{{ route('admin.requests.index') }}" class="ob-back"><i class="ph ph-caret-left"></i> Back to requests</a>

        @include('admin.partials.ui')

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">Blood request</div>
                <h1>Request #{{ $bloodRequest->id }} <span class="ob-badge {{ $statusClass }} ms-1" style="vertical-align: middle;">{{ $statusLabel }}</span></h1>
                <p class="ob-head-sub">
                    <span class="ob-bt">{{ $bloodRequest->blood_type_needed }}</span> &times; {{ $bloodRequest->units_needed }} bag{{ $bloodRequest->units_needed === 1 ? '' : 's' }}
                    sent to {{ $org->org_name ?? 'a deleted organization' }}, posted {{ $bloodRequest->created_at->toDisplay()->format('F j, Y') }}.
                </p>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-7">
                <div class="ob-panel mb-3">
                    <p class="ob-panel-title mb-2"><i class="ph ph-clipboard-text"></i> The request</p>
                    <div class="rq-row"><span class="k">Blood type needed</span><span class="v"><span class="ob-bt">{{ $bloodRequest->blood_type_needed }}</span></span></div>
                    <div class="rq-row"><span class="k">Bags</span><span class="v">{{ $bloodRequest->units_needed }}</span></div>
                    <div class="rq-row"><span class="k">Priority</span><span class="v">{{ $bloodRequest->effective_urgency ? ucfirst($bloodRequest->effective_urgency) : 'Not set yet by the blood bank' }}</span></div>
                    <div class="rq-row"><span class="k">Where it is needed</span><span class="v">{{ $bloodRequest->hospital_location ?: 'Not given' }}</span></div>
                    <div class="rq-row"><span class="k">City</span><span class="v">{{ trim($bloodRequest->city.($bloodRequest->province ? ', '.$bloodRequest->province : '')) ?: 'Not given' }}</span></div>
                    <div class="rq-row"><span class="k">Needed by</span><span class="v">{{ $bloodRequest->expires_at ? $bloodRequest->expires_at->toDisplay()->format('F j, Y') : 'No date given' }}</span></div>
                    <p class="ob-muted mt-2 mb-0" style="font-size:.82rem;">The notes and the supporting document are visible only to the blood bank handling the request.</p>
                </div>

                <div class="ob-panel mb-3">
                    <p class="ob-panel-title mb-2"><i class="ph ph-clock-countdown"></i> What happened</p>
                    <div class="rq-row"><span class="k">Posted</span><span class="v">{{ $when($bloodRequest->created_at) }}</span></div>
                    <div class="rq-row"><span class="k">Priority confirmed</span><span class="v">{{ $bloodRequest->priority_confirmed ? 'Yes' : 'Not yet' }}</span></div>
                    <div class="rq-row"><span class="k">Donors called (for stock)</span><span class="v">{{ $when($bloodRequest->donors_alerted_at) ?? 'No' }}</span></div>
                    <div class="rq-row"><span class="k">Requester warned it was closing</span><span class="v">{{ $when($bloodRequest->closing_warned_at) ?? 'No' }}</span></div>
                    <div class="rq-row"><span class="k">Bags released</span><span class="v">{{ $when($bloodRequest->dispatched_at) ?? 'Not yet' }}</span></div>
                </div>

                <div class="ob-panel">
                    <p class="ob-panel-title mb-2"><i class="ph ph-drop-half"></i> Bags issued to this request</p>
                    @if ($units->isEmpty())
                        <p class="ob-muted mb-0">No bags have been issued to this request.</p>
                    @else
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($units as $unit)
                                <span class="ob-badge ob-badge-grey" title="{{ $unit->volume_ml }} ml">{{ $unit->unit_number }} <span class="ob-bt ms-1">{{ $unit->blood_type }}</span></span>
                            @endforeach
                        </div>
                        <p class="ob-muted mt-2 mb-0" style="font-size:.82rem;">The organization can trace each bag by its number under Trace a bag.</p>
                    @endif
                </div>
            </div>

            <div class="col-lg-5">
                <div class="ob-panel mb-3">
                    <p class="ob-panel-title mb-2"><i class="ph ph-buildings"></i> Sent to</p>
                    @if ($org)
                        <div class="rq-row"><span class="k">Organization</span><span class="v">{{ $org->org_name }}</span></div>
                        <div class="rq-row"><span class="k">City</span><span class="v">{{ $org->city ?: 'Not given' }}</span></div>
                        <div class="rq-row"><span class="k">Status</span><span class="v">{{ ucfirst($org->verification_status) }}</span></div>
                        <a href="{{ route('admin.organizations.index', ['status' => $org->verification_status]) }}#org-{{ $org->id }}" class="ob-btn ob-btn-sm mt-2"><i class="ph ph-buildings"></i> Open in Organizations</a>
                    @else
                        <p class="ob-muted mb-0">That organization no longer exists.</p>
                    @endif
                </div>

                <div class="ob-panel mb-3">
                    <p class="ob-panel-title mb-2"><i class="ph ph-user"></i> Requested by</p>
                    @if ($bloodRequest->requester)
                        <div class="rq-row"><span class="k">Account</span><span class="v">{{ $bloodRequest->requester->name }}</span></div>
                        <p class="ob-muted mb-2" style="font-size:.82rem;">Shown here so you can follow up on a complaint. The list and the CSV export never name requesters.</p>
                        <a href="{{ route('admin.users.show', $bloodRequest->requester) }}" class="ob-btn ob-btn-sm"><i class="ph ph-user-gear"></i> Open the account</a>
                    @else
                        <p class="ob-muted mb-0">The requester's account was deleted. The request is kept without a name.</p>
                    @endif
                </div>

                <div class="ob-panel">
                    <p class="ob-panel-title mb-2"><i class="ph ph-hand-heart"></i> Donor responses</p>
                    @php $answered = (int) $responses->sum(); @endphp
                    @if ($answered === 0)
                        <p class="ob-muted mb-0">No donors have offered to help with this request.</p>
                    @else
                        <div class="rq-row"><span class="k">Offered to help</span><span class="v">{{ (int) ($responses['interested'] ?? 0) }}</span></div>
                        <div class="rq-row"><span class="k">Confirmed by the organization</span><span class="v">{{ (int) ($responses['confirmed'] ?? 0) }}</span></div>
                        <div class="rq-row"><span class="k">Declined</span><span class="v">{{ (int) ($responses['declined'] ?? 0) }}</span></div>
                        <p class="ob-muted mt-2 mb-0" style="font-size:.82rem;">Counts only. Who offered stays with the organization.</p>
                    @endif
                </div>
            </div>
        </div>

    </div>

</x-layouts.admin>
