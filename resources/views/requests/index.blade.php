<x-landingPage.sidebar heading="Open Blood Requests" subheading="People who need blood right now. Tell the blood bank you can help.">

    @php
        $urgencyMeta = [
            'critical' => ['class' => 'text-bg-danger', 'label' => 'Critical'],
            'medium' => ['class' => 'text-bg-warning', 'label' => 'Medium'],
            'low' => ['class' => 'text-bg-secondary', 'label' => 'Low'],
        ];
        $responseMeta = [
            'interested' => ['class' => 'text-bg-warning', 'label' => 'You offered to help'],
            'confirmed' => ['class' => 'text-bg-success', 'label' => 'Confirmed by the blood bank'],
            'declined' => ['class' => 'text-bg-secondary', 'label' => 'Not needed this time'],
        ];
    @endphp

    <style>
        .fdd-banner { position: relative; background: #7A231D; border-radius: 20px; padding: 2.1rem 2.25rem; }
        .fdd-banner .eyebrow { color: #F0B8AE; font-weight: 700; font-size: .82rem; letter-spacing: .04em; display: flex; align-items: center; gap: .4rem; }
        .fdd-banner h1 { color: #fff; font-weight: 800; font-size: 1.9rem; margin: .3rem 0 .6rem; letter-spacing: -0.01em; }
        .fdd-banner p { color: rgba(255,255,255,.82); max-width: 36rem; margin: 0; }
        .fdd-req { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.25rem; height: 100%; display: flex; flex-direction: column; }
        .fdd-req .type { font-weight: 800; font-size: 1.5rem; color: #7A231D; line-height: 1; }
        .fdd-req .meta { color: #6B6862; font-size: .85rem; }
        .fdd-req .meta i { color: #A6322F; }
        .fdd-btn-help { background: #7A231D; border: 0; color: #fff; border-radius: 10px; padding: .6rem 1rem; font-weight: 700; font-size: .88rem; width: 100%; }
        .fdd-btn-help:hover { background: #611B16; color: #fff; }
    </style>

    <div class="fdd-banner mb-4">
        <div class="eyebrow"><i class="bi bi-heart-pulse-fill"></i> HELP A REQUEST</div>
        <h1>Open Blood Requests</h1>
        <p>These requests are waiting on donors. Offer to help and the blood bank handling the request will confirm with you.</p>
    </div>

    @if (session('success'))
        <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> {{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}</div>
    @endif

    @unless ($donorProfile)
        <div class="alert alert-warning d-flex align-items-center justify-content-between flex-wrap gap-2">
            <span><i class="bi bi-info-circle-fill"></i> You need a donor card before you can offer to help.</span>
            <a href="{{ route('donors.create') }}" class="btn btn-sm btn-dark">Become a donor</a>
        </div>
    @endunless

    <div class="row g-3">
        @forelse ($requests as $bloodRequest)
            @php
                $urgency = $urgencyMeta[$bloodRequest->priority_confirmed ? $bloodRequest->confirmed_urgency : $bloodRequest->urgency] ?? $urgencyMeta['low'];
                $myResponse = $myResponses[$bloodRequest->id] ?? null;
                $donated = in_array($bloodRequest->id, $donatedTo);
            @endphp
            <div class="col-md-6 col-xl-4">
                <div class="fdd-req">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <div class="type">{{ $bloodRequest->blood_type_needed }}</div>
                            <div class="meta mt-1">{{ $bloodRequest->units_needed }} unit{{ $bloodRequest->units_needed === 1 ? '' : 's' }} needed</div>
                        </div>
                        <span class="badge {{ $urgency['class'] }}">{{ $urgency['label'] }}</span>
                    </div>

                    <div class="meta mb-1"><i class="bi bi-hospital"></i> {{ $bloodRequest->hospital_location }}, {{ $bloodRequest->city }}</div>
                    <div class="meta mb-1"><i class="bi bi-building"></i> Handled by {{ $bloodRequest->organization->org_name ?? 'a blood bank' }}</div>
                    <div class="meta mb-3">
                        <i class="bi bi-calendar-event"></i>
                        {{ $bloodRequest->expires_at ? 'Needed by ' . $bloodRequest->expires_at->format('M j, Y') : 'No deadline set' }}
                    </div>

                    <div class="mt-auto">
                        @if ($bloodRequest->requester_id === auth()->id())
                            <span class="badge text-bg-light border w-100 py-2">This is your request</span>
                        @elseif ($donated)
                            <span class="badge text-bg-success w-100 py-2"><i class="bi bi-check-circle-fill"></i> You donated for this request</span>
                        @elseif ($myResponse)
                            <span class="badge {{ $responseMeta[$myResponse->status]['class'] }} w-100 py-2 mb-2">{{ $responseMeta[$myResponse->status]['label'] }}</span>
                            @if ($myResponse->status !== 'declined')
                                <form method="POST" action="{{ route('requests.withdraw', $bloodRequest) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-secondary w-100">Withdraw my offer</button>
                                </form>
                            @endif
                        @elseif ($donorProfile)
                            <form method="POST" action="{{ route('requests.respond', $bloodRequest) }}">
                                @csrf
                                <button type="submit" class="fdd-btn-help"><i class="bi bi-heart-fill"></i> I can help</button>
                            </form>
                        @else
                            <a href="{{ route('donors.create') }}" class="btn btn-outline-secondary w-100">Become a donor to help</a>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <p class="text-muted">No open requests right now. Check back soon.</p>
            </div>
        @endforelse
    </div>

</x-landingPage.sidebar>
