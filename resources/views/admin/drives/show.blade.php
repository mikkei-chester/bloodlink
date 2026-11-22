<x-layouts.admin :heading="$drive->title" subheading="Donation drive detail">

    @php
        [$statusLabel, $statusClass] = $statuses[$drive->status] ?? [ucfirst($drive->status), 'ob-badge-grey'];
        $org = $drive->organization;
        $neededText = match ($needed['source']) {
            'organizer' => 'Chosen by the organizer',
            'stock' => 'Types the organization is short of',
            default => 'Every type',
        };
    @endphp

    <style>
        .dr-row { display: flex; justify-content: space-between; gap: 1rem; padding: .55rem 0; border-bottom: 1px solid var(--bl-divider); font-size: .88rem; }
        .dr-row:last-child { border-bottom: 0; }
        .dr-row .k { color: var(--bl-muted); }
        .dr-row .v { font-weight: 600; text-align: right; overflow-wrap: anywhere; }
        .dr-facts { display: flex; gap: 1.75rem; flex-wrap: wrap; }
        .dr-fact .n { font-size: 1.35rem; font-weight: 700; font-variant-numeric: tabular-nums; line-height: 1.15; }
        .dr-fact .l { font-size: .68rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--bl-muted); }
    </style>

    <div class="ob" style="max-width: 72rem; margin: 0 auto;">

        <a href="{{ route('admin.drives.index') }}" class="ob-back"><i class="ph ph-caret-left"></i> Back to drives</a>

        @include('admin.partials.ui')

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">Donation drive</div>
                <h1>{{ $drive->title }} <span class="ob-badge {{ $statusClass }} ms-1" style="vertical-align: middle;">{{ $statusLabel }}</span></h1>
                <p class="ob-head-sub">
                    {{ $drive->date->format('l, F j, Y') }}, {{ $drive->timeRange() }}, hosted by {{ $org->org_name ?? 'a deleted organization' }}.
                </p>
            </div>
        </div>

        <div class="ob-panel mb-3">
            <div class="dr-facts">
                <div class="dr-fact"><div class="n">{{ $stats['signedUp'] }}@if ($drive->max_signups)<span class="ob-muted" style="font-size:.9rem; font-weight:600;"> / {{ $drive->max_signups }}</span>@endif</div><div class="l">Signed up</div></div>
                <div class="dr-fact"><div class="n">{{ $stats['attended'] }}</div><div class="l">Attended</div></div>
                <div class="dr-fact"><div class="n">{{ $stats['bags'] }}</div><div class="l">Bags collected</div></div>
                <div class="dr-fact"><div class="n">{{ $stats['noShows'] }}</div><div class="l">No-shows</div></div>
                <div class="dr-fact"><div class="n">{{ $stats['walkIns'] }}</div><div class="l">Walk-ins</div></div>
            </div>
            <p class="ob-muted mt-2 mb-0" style="font-size:.82rem;">Counts only. Who signed up or gave stays with the organization. {{ $stats['cancelledSignups'] }} sign-up{{ $stats['cancelledSignups'] === 1 ? ' was' : 's were' }} cancelled.</p>
        </div>

        <div class="row g-3">
            <div class="col-lg-7">
                <div class="ob-panel mb-3">
                    <p class="ob-panel-title mb-2"><i class="ph ph-calendar-heart"></i> The drive</p>
                    <div class="dr-row"><span class="k">Date</span><span class="v">{{ $drive->date->format('F j, Y') }}</span></div>
                    <div class="dr-row"><span class="k">Time</span><span class="v">{{ $drive->timeRange() }}</span></div>
                    <div class="dr-row"><span class="k">City</span><span class="v">{{ $drive->city ?: 'Not given' }}</span></div>
                    <div class="dr-row"><span class="k">Address</span><span class="v">{{ $drive->address ?: 'Not given' }}</span></div>
                    <div class="dr-row"><span class="k">Contact</span><span class="v">{{ $drive->contact_name ?: 'The organization' }}{{ $drive->contact_phone ? ', '.$drive->contact_phone : '' }}</span></div>
                    <div class="dr-row"><span class="k">Sign-up limit</span><span class="v">{{ $drive->max_signups ?: 'No limit' }}</span></div>
                    <div class="dr-row"><span class="k">Announced to donors</span><span class="v">{{ $drive->donors_announced_at ? $drive->donors_announced_at->toDisplay()->format('M j, Y · g:i A') : 'Not yet' }}</span></div>
                </div>

                @if (filled($drive->description) || filled($drive->donor_notes))
                    <div class="ob-panel">
                        <p class="ob-panel-title mb-2"><i class="ph ph-info"></i> What donors are told</p>
                        @if (filled($drive->description))<p class="mb-2">{{ $drive->description }}</p>@endif
                        @if (filled($drive->donor_notes))<p class="ob-muted mb-0">{{ $drive->donor_notes }}</p>@endif
                    </div>
                @endif
            </div>

            <div class="col-lg-5">
                <div class="ob-panel mb-3">
                    <p class="ob-panel-title mb-2"><i class="ph ph-drop-half"></i> Blood types</p>
                    <div class="dr-row"><span class="k">Needed</span><span class="v">
                        @if ($needed['types'] === [])
                            Every type
                        @else
                            @foreach ($needed['types'] as $bt)<span class="ob-bt">{{ $bt }}</span> @endforeach
                        @endif
                    </span></div>
                    <div class="dr-row"><span class="k">How it was decided</span><span class="v">{{ $neededText }}</span></div>
                    <div class="dr-row"><span class="k">Bags collected</span><span class="v">
                        @if ($byType->isEmpty())
                            None yet
                        @else
                            @foreach ($byType as $bt => $bags)<span class="ob-bt">{{ $bt }}</span> &times; {{ (int) $bags }}&nbsp; @endforeach
                        @endif
                    </span></div>
                </div>

                <div class="ob-panel">
                    <p class="ob-panel-title mb-2"><i class="ph ph-buildings"></i> Hosted by</p>
                    @if ($org)
                        <div class="dr-row"><span class="k">Organization</span><span class="v">{{ $org->org_name }}</span></div>
                        <div class="dr-row"><span class="k">City</span><span class="v">{{ $org->city ?: 'Not given' }}</span></div>
                        <div class="dr-row"><span class="k">Status</span><span class="v">{{ ucfirst($org->verification_status) }}</span></div>
                        <a href="{{ route('admin.organizations.index', ['status' => $org->verification_status]) }}#org-{{ $org->id }}" class="ob-btn ob-btn-sm mt-2"><i class="ph ph-buildings"></i> Open in Organizations</a>
                    @else
                        <p class="ob-muted mb-0">That organization no longer exists.</p>
                    @endif
                </div>
            </div>
        </div>

    </div>

</x-layouts.admin>
