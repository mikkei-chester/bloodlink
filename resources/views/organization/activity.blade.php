<x-layouts.organization heading="Activity Log" subheading="A record of actions taken on your organization's account">

    @php
        // Icon and tint by the kind of action, read from its name.
        $kind = function (string $action): array {
            $a = strtolower($action);

            return match (true) {
                str_contains($a, 'drive') || str_contains($a, 'donation') => ['bi-megaphone-fill', '#DCE9F7', '#2C6BA6'],
                str_contains($a, 'stock') || str_contains($a, 'unit') || str_contains($a, 'dispatch') => ['bi-droplet-fill', '#FBE3E1', '#A6322F'],
                str_contains($a, 'request') || str_contains($a, 'priority') || str_contains($a, 'response') => ['bi-clipboard2-pulse-fill', '#FCF3D9', '#8C5D00'],
                default => ['bi-gear-fill', 'var(--bl-neutral)', '#4A4744'],
            };
        };

        $today = now()->localDate()->toDateString();
        $yesterday = now()->localDate()->subDay()->toDateString();
        $byDay = $logs->getCollection()->groupBy(fn ($log) => $log->created_at->toDisplay()->toDateString());
    @endphp

    <style>
        .al-day { font-size: .7rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--bl-muted); margin: 1rem 0 .4rem; }
        .al-day:first-child { margin-top: 0; }
        .al-item { display: flex; align-items: flex-start; gap: .8rem; padding: .6rem 0; border-bottom: 1px solid var(--bl-divider); }
        .al-item:last-child { border-bottom: 0; }
        .al-icon { width: 34px; height: 34px; border-radius: 9px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: .9rem; }
        .al-action { font-weight: 700; font-size: .9rem; }
        .al-desc { color: var(--bl-text-2); font-size: .84rem; }
        .al-time { flex-shrink: 0; color: var(--bl-muted); font-size: .8rem; white-space: nowrap; font-variant-numeric: tabular-nums; }
    </style>

    <div class="ob" style="max-width: 62rem; margin: 0 auto;">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">{{ $org->org_name }}</div>
                <h1>Activity log</h1>
                <p class="ob-head-sub">{{ number_format($logs->total()) }} action{{ $logs->total() === 1 ? '' : 's' }}{{ $search !== '' ? ' match your search' : ' recorded for '.$org->org_name.', by everyone who works here' }}.</p>
            </div>

            <form method="GET" action="{{ route('organization.audit.index') }}" class="d-flex gap-2">
                @if ($category)<input type="hidden" name="category" value="{{ $category }}">@endif
                <input type="search" name="q" value="{{ $search }}" class="ob-input form-control" style="width: 16rem;" placeholder="Search actions..." aria-label="Search the activity log">
                <button type="submit" class="ob-btn ob-btn-primary"><i class="ph ph-magnifying-glass"></i> Search</button>
                @if ($search !== '')
                    <a href="{{ route('organization.audit.index') }}" class="ob-btn">Clear</a>
                @endif
            </form>
        </div>

        @include('organization.partials.ui')

        <div class="ob-panel">
            @include('partials.audit-categories', ['route' => 'organization.audit.index', 'keep' => request()->only(['q']), 'signInsRoute' => auth()->user()->canManageOrganization() ? 'organization.sign-ins.index' : null])

            @forelse ($byDay as $day => $entries)
                <div class="al-day">
                    {{ $day === $today ? 'Today' : ($day === $yesterday ? 'Yesterday' : \Carbon\Carbon::parse($day)->format('l, F j, Y')) }}
                </div>
                @foreach ($entries as $log)
                    @php [$icon, $bg, $fg] = $kind($log->action); @endphp
                    <div class="al-item">
                        <span class="al-icon" style="background: {{ $bg }}; color: {{ $fg }};"><i class="{{ \App\Support\Icons::classes($icon) }}"></i></span>
                        <div class="me-auto" style="min-width:0;">
                            <div class="al-action">{{ $log->action }}</div>
                            <div class="al-desc">{{ $log->description }}</div>
                            <div class="al-desc"><i class="ph ph-user" aria-hidden="true"></i> {{ $log->actorName() }}</div>
                        </div>
                        <span class="al-time" title="{{ $log->created_at->diffForHumans() }}">{{ $log->created_at->toDisplay()->format('g:i A') }}</span>
                    </div>
                @endforeach
            @empty
                <p class="ob-muted text-center py-4 mb-0">{{ $search !== '' || $category ? 'Nothing matches these filters.' : 'No activity logged yet.' }}</p>
            @endforelse
        </div>

        <div class="mt-3 ob-pagination">{{ $logs->links() }}</div>

    </div>

</x-layouts.organization>
