<x-layouts.admin heading="Audit Log" subheading="Track admin actions across the platform">

    @php
        // Icon and tint by the kind of action, matched on keywords so new action names still get one.
        $kind = function (string $action): array {
            $a = strtolower($action);

            return match (true) {
                (bool) preg_match('/reject|declin|cancel|withdr/', $a) => ['bi-x-circle-fill', '#FBE3E1', '#A6322F'],
                (bool) preg_match('/approv|verif|confirm/', $a) => ['bi-check-circle-fill', '#DCEEE0', '#2E7D42'],
                (bool) preg_match('/delet|remov|discard/', $a) => ['bi-trash-fill', 'var(--bl-neutral)', '#4A4744'],
                (bool) preg_match('/updat|chang|adjust|status/', $a) => ['bi-pencil-fill', '#FCF3D9', '#8C5D00'],
                (bool) preg_match('/post|creat|regist|sign|log|intake|sent/', $a) => ['bi-plus-circle-fill', '#DCE9F7', '#2C6BA6'],
                default => ['bi-activity', 'var(--bl-neutral)', '#4A4744'],
            };
        };

        $today = now()->localDate()->toDateString();
        $yesterday = now()->localDate()->subDay()->toDateString();
        $byDay = $logs->getCollection()->groupBy(fn ($log) => $log->created_at->toDisplay()->toDateString());
        $isFiltered = request()->anyFilled(['q', 'action', 'category']);
    @endphp

    <style>
        .au-day { font-size: .7rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--bl-muted); margin: 1rem 0 .3rem; }
        .au-day:first-child { margin-top: 0; }
        .au-item { display: flex; align-items: flex-start; gap: .8rem; padding: .55rem 0; border-bottom: 1px solid var(--bl-divider); }
        .au-item:last-child { border-bottom: 0; }
        .au-icon { width: 34px; height: 34px; border-radius: 9px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: .9rem; }
        .au-action { font-weight: 700; font-size: .9rem; }
        .au-desc { color: var(--bl-text-2); font-size: .84rem; }
        .au-meta { flex-shrink: 0; text-align: right; font-size: .8rem; color: var(--bl-muted); white-space: nowrap; line-height: 1.35; }
        .au-meta .by { color: var(--bl-text); font-weight: 600; }
    </style>

    <div class="ob">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">Admin console</div>
                <h1>Audit log</h1>
                <p class="ob-head-sub">{{ number_format($logs->total()) }} action{{ $logs->total() === 1 ? '' : 's' }}{{ $isFiltered ? ' match the filters' : ' recorded across the platform' }}, newest first.</p>
            </div>
        </div>

        @include('admin.partials.ui')

        <div class="ob-panel">
            @include('partials.audit-categories', ['route' => 'admin.audit.index', 'signInsRoute' => 'admin.sign-ins.index', 'keep' => request()->only(['q', 'action'])])

            <form method="GET" action="{{ route('admin.audit.index') }}" class="ad-toolbar mt-0">
                @if ($category)<input type="hidden" name="category" value="{{ $category }}">@endif
                <input type="search" name="q" class="ob-input form-control search" placeholder="Search actions or descriptions..." value="{{ request('q') }}" aria-label="Search the audit log">
                <select name="action" class="ob-input form-select" style="width:auto; max-width: 16rem;" aria-label="Action">
                    <option value="">All actions</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
                    @endforeach
                </select>
                <button type="submit" class="ob-btn ob-btn-primary"><i class="ph ph-funnel"></i> Filter</button>
                @if ($isFiltered)
                    <a href="{{ route('admin.audit.index') }}" class="ob-btn">Clear</a>
                @endif
            </form>

            @forelse ($byDay as $day => $entries)
                <div class="au-day">
                    {{ $day === $today ? 'Today' : ($day === $yesterday ? 'Yesterday' : \Carbon\Carbon::parse($day)->format('l, F j, Y')) }}
                </div>
                @foreach ($entries as $log)
                    @php [$icon, $bg, $fg] = $kind($log->action); @endphp
                    <div class="au-item">
                        <span class="au-icon" style="background: {{ $bg }}; color: {{ $fg }};"><i class="{{ \App\Support\Icons::classes($icon) }}"></i></span>
                        <div class="me-auto" style="min-width:0;">
                            <div class="au-action">{{ $log->action }}</div>
                            <div class="au-desc">{{ $log->description }}</div>
                        </div>
                        <div class="au-meta">
                            <div class="by">{{ $log->actorName() }}</div>
                            <div title="{{ $log->created_at->diffForHumans() }}">{{ $log->created_at->toDisplay()->format('g:i A') }}</div>
                        </div>
                    </div>
                @endforeach
            @empty
                <p class="ob-muted text-center py-4 mb-0">{{ $isFiltered ? 'No actions match these filters.' : 'No actions logged yet.' }}</p>
            @endforelse
        </div>

        <div class="mt-3 ob-pagination">{{ $logs->links() }}</div>

    </div>

</x-layouts.admin>
