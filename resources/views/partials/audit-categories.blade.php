{{--
    Tabs that narrow an audit page to one kind of activity, with counts, and a way over to the sign-in
    record (which is a separate table). Needs $route, $category, $categoryCounts; $keep carries the
    search words across; $signInsRoute is omitted when the viewer may not open the sign-ins page.
--}}
@php
    $tabs = \App\Support\AuditCategories::labels();
    $url = fn (?string $key) => route($route, array_filter($keep + ['category' => $key]));
@endphp
<style>
    .ac-tab { display: inline-flex; align-items: center; gap: .45rem; border: 1px solid var(--bl-border-strong); background: #fff; color: var(--bl-text-2); font-size: .82rem; font-weight: 600; padding: .4rem .8rem; border-radius: 999px; text-decoration: none; }
    .ac-tab:hover { border-color: var(--bl-crimson); color: var(--bl-crimson); }
    .ac-tab.active { background: var(--bl-crimson); border-color: var(--bl-crimson); color: #fff; }
    .ac-tab .cnt { font-size: .72rem; font-weight: 700; background: var(--bl-neutral); color: var(--bl-text-2); border-radius: 999px; padding: 0 .45rem; font-variant-numeric: tabular-nums; }
    .ac-tab.active .cnt { background: rgba(255,255,255,.22); color: #fff; }
</style>
<nav class="d-flex gap-2 flex-wrap align-items-center mb-2" aria-label="Kind of activity">
    <a href="{{ $url(null) }}" class="ac-tab {{ $category ? '' : 'active' }}">All <span class="cnt">{{ number_format(array_sum($categoryCounts)) }}</span></a>
    @foreach ($tabs as $key => $label)
        <a href="{{ $url($key) }}" class="ac-tab {{ $category === $key ? 'active' : '' }}">{{ $label }} <span class="cnt">{{ number_format($categoryCounts[$key] ?? 0) }}</span></a>
    @endforeach
    @isset($signInsRoute)
        <a href="{{ route($signInsRoute) }}" class="ac-tab"><i class="ph ph-sign-in"></i> Sign-ins</a>
    @endisset
</nav>
