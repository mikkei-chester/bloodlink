<x-layouts.member heading="Activity Log" subheading="Track your recent activities and account actions">

    {{-- Data is provided by ActivityLogController --}}

    @php
        $colors = [
            'success' => ['#DCEEE0', '#2E7D42'],
            'primary' => ['#FBE3E1', '#A6322F'],
            'warning' => ['#FCF3D9', '#8C5D00'],
            'muted'   => ['var(--bl-neutral)', '#4A4744'],
        ];

        $today = now()->localDate()->toDateString();
        $yesterday = now()->localDate()->subDay()->toDateString();
        $byDay = collect($activities)->groupBy(fn ($a) => $a['at']->toDisplay()->toDateString());
    @endphp

    <style>
        .ua-day { font-size: .7rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--bl-muted); margin: 1rem 0 .2rem; }
        .ua-group:first-child .ua-day { margin-top: 0; }
        .ua-time { flex-shrink: 0; color: var(--bl-muted); font-size: .8rem; white-space: nowrap; font-variant-numeric: tabular-nums; }
    </style>

    <div class="ob" style="max-width: 62rem; margin: 0 auto;">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">Your account</div>
                <h1>Activity log</h1>
                <p class="ob-head-sub">What you have done and what the blood banks and administrators have told you, newest first.</p>
            </div>
        </div>

        @include('member.partials.ui')

        <div class="mb-tabs mb-3" id="uaTabs">
            <button type="button" class="mb-tab active" data-type="all">All <span class="cnt">{{ count($activities) }}</span></button>
            @foreach (['request' => 'bi-clipboard2-pulse', 'donation' => 'bi-droplet-fill', 'account' => 'bi-person'] as $type => $icon)
                <button type="button" class="mb-tab" data-type="{{ $type }}"><i class="{{ \App\Support\Icons::classes($icon) }}"></i> {{ $typeLabels[$type] }} <span class="cnt">{{ $counts[$type] ?? 0 }}</span></button>
            @endforeach
        </div>

        <div class="ob-panel" id="uaList">
            @forelse ($byDay as $day => $entries)
                <div class="ua-group">
                    <div class="ua-day">
                        {{ $day === $today ? 'Today' : ($day === $yesterday ? 'Yesterday' : \Carbon\Carbon::parse($day)->format('l, F j, Y')) }}
                    </div>
                    @foreach ($entries as $a)
                        @php [$bg, $fg] = $colors[$a['color']] ?? $colors['muted']; @endphp
                        <div class="mb-row" data-type="{{ $a['type'] }}">
                            <span class="mb-icon" style="background: {{ $bg }}; color: {{ $fg }};"><i class="{{ \App\Support\Icons::classes($a['icon']) }}"></i></span>
                            <div class="me-auto" style="min-width:0;">
                                <div style="font-weight:700; font-size:.9rem;">{{ $a['label'] }}</div>
                                <div class="ob-muted" style="font-size:.84rem;">{{ $a['desc'] }}</div>
                            </div>
                            <span class="ua-time" title="{{ $a['when'] }}">{{ $a['at']->toDisplay()->format('g:i A') }}</span>
                        </div>
                    @endforeach
                </div>
            @empty
                <div class="mb-empty"><i class="ph ph-tray"></i><div class="t">No activity yet</div></div>
            @endforelse

            <div class="mb-empty" id="uaEmpty" style="display:none;">
                <i class="ph ph-funnel"></i>
                <div class="t">Nothing in this category yet</div>
            </div>
        </div>

    </div>

    @push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        (function () {
            const tabs = document.querySelectorAll('#uaTabs .mb-tab');
            const groups = Array.from(document.querySelectorAll('#uaList .ua-group'));
            const emptyMsg = document.getElementById('uaEmpty');

            tabs.forEach((tab) => {
                tab.addEventListener('click', () => {
                    tabs.forEach((t) => t.classList.toggle('active', t === tab));

                    let visible = 0;
                    groups.forEach((group) => {
                        let inGroup = 0;
                        group.querySelectorAll('.mb-row').forEach((row) => {
                            const show = tab.dataset.type === 'all' || row.dataset.type === tab.dataset.type;
                            row.style.display = show ? '' : 'none';
                            if (show) inGroup++;
                        });
                        group.style.display = inGroup > 0 ? '' : 'none'; // hide a day with nothing left in it
                        visible += inGroup;
                    });
                    emptyMsg.style.display = groups.length > 0 && visible === 0 ? '' : 'none';
                });
            });
        })();
    </script>
    @endpush
</x-layouts.member>
