<x-layouts.organization heading="Donation Drives" subheading="Create and manage your organization's donation drives">

    @php
        $statusMeta = [
            'upcoming' => ['Upcoming', 'ob-badge-amber'],
            'ongoing' => ['Ongoing', 'ob-badge-green'],
            'completed' => ['Completed', 'ob-badge-grey'],
            'cancelled' => ['Cancelled', 'ob-badge-red'],
        ];
    @endphp

    <style>
        .dd-card { display: flex; align-items: center; gap: 1rem; background: #fff; border: 1px solid var(--bl-border); border-radius: 14px; padding: .85rem 1.1rem; margin-bottom: .6rem; }
        .dd-date { flex-shrink: 0; width: 50px; text-align: center; background: var(--bl-hover); border-radius: 10px; padding: .4rem 0; line-height: 1.1; }
        .dd-date .m { display: block; font-size: .64rem; font-weight: 800; text-transform: uppercase; color: #A6322F; }
        .dd-date .d { display: block; font-size: 1.15rem; font-weight: 800; }
        .dd-title { font-weight: 700; font-size: .95rem; }
        .dd-counts { display: flex; gap: 1.1rem; flex-shrink: 0; }
        .dd-counts div { text-align: center; line-height: 1.15; }
        .dd-counts .n { font-weight: 700; font-size: 1rem; font-variant-numeric: tabular-nums; }
        .dd-counts .l { font-size: .68rem; color: var(--bl-muted); text-transform: uppercase; letter-spacing: .04em; font-weight: 700; }
        @media (max-width: 575.98px) { .dd-card { flex-wrap: wrap; } }
    </style>

    <div class="ob">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">{{ $org->org_name }}</div>
                <h1>Donation drives</h1>
                <p class="ob-head-sub">{{ $drives->count() }} drive{{ $drives->count() === 1 ? '' : 's' }} posted. Announce an event, then record donations as they come in.</p>
            </div>
            <a href="{{ route('organization.drives.reports') }}" class="ob-btn"><i class="bi bi-clipboard-data"></i> Reports</a>
            <a href="{{ route('organization.drives.create') }}" class="ob-btn ob-btn-primary"><i class="bi bi-plus-lg"></i> New drive</a>
        </div>

        @include('organization.partials.ui')

        @forelse ($drives as $drive)
            @php [$statusLabel, $statusClass] = $statusMeta[$drive->status] ?? ['Upcoming', 'ob-badge-amber']; @endphp
            <div class="dd-card">
                <div class="dd-date">
                    <span class="m">{{ $drive->date->format('M') }}</span>
                    <span class="d">{{ $drive->date->format('j') }}</span>
                </div>
                <div class="me-auto" style="min-width:0;">
                    <div class="dd-title">{{ $drive->title }} <span class="ob-badge {{ $statusClass }} ms-1">{{ $statusLabel }}</span></div>
                    <div class="ob-muted"><i class="bi bi-geo-alt"></i> {{ $drive->city }} &middot; {{ $drive->date->format('Y') }} &middot; {{ $drive->timeRange() }}</div>
                </div>
                <div class="dd-counts">
                    <div><div class="n">{{ $drive->active_signups_count }}</div><div class="l">Signed up</div></div>
                    <div><div class="n">{{ $drive->drive_donations_count }}</div><div class="l">Logged</div></div>
                </div>
                <a href="{{ route('organization.drives.show', $drive) }}" class="ob-btn ob-btn-sm">View details</a>
            </div>
        @empty
            <div class="ob-panel text-center py-5">
                <p class="ob-muted mb-3">No drives posted yet.</p>
                <a href="{{ route('organization.drives.create') }}" class="ob-btn ob-btn-primary"><i class="bi bi-plus-lg"></i> Post your first drive</a>
            </div>
        @endforelse

    </div>

</x-layouts.organization>
