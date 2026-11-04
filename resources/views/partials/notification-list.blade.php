{{--
    A staff account's notifications, newest first, for the organization and admin Notifications pages.
    Expects $items (title, subtitle, at, unread, url, action) and $notifications (the paginator).
    A notification with a destination is one link, row-wide (Fitts), instead of a repeated
    "Open the stock page" under every row.
--}}
@php
    // Alerts saved before 2026-11-04 end with the same advice every time; it is the link's job now.
    $repeated = [' You can call matching donors from the stock page.', ' The organization decides whether to call donors.'];
@endphp
<style>
    .nl-item { display: flex; align-items: flex-start; gap: .8rem; padding: .65rem .5rem; margin: 0 -.5rem; border-bottom: 1px solid var(--bl-divider); border-radius: 8px; color: inherit; text-decoration: none; }
    .nl-item:last-child { border-bottom: 0; }
    a.nl-item:hover { background: var(--bl-hover); color: inherit; }
    a.nl-item:focus-visible { outline: 2px solid var(--bl-crimson); outline-offset: 1px; }
    .nl-icon { width: 32px; height: 32px; border-radius: 9px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; background: var(--bl-crimson-tint); color: var(--bl-crimson); }
    .nl-title { font-weight: 700; font-size: .9rem; color: var(--bl-text); }
    .nl-sub { color: var(--bl-muted); font-size: .84rem; }
    .nl-side { flex-shrink: 0; display: flex; align-items: center; gap: .5rem; color: var(--bl-muted); font-size: .8rem; white-space: nowrap; }
    .nl-new { display: inline-block; margin-left: .35rem; font-size: .66rem; font-weight: 700; padding: .1rem .45rem; border-radius: 999px; background: var(--bl-crimson); color: #fff; vertical-align: 1px; }
</style>

<div class="ob-panel">
    @forelse ($items as $item)
        @php $tag = $item['url'] ? 'a' : 'div'; @endphp
        <{{ $tag }} class="nl-item" @if ($item['url']) href="{{ $item['url'] }}" title="{{ $item['action'] }}" @endif>
            <span class="nl-icon" aria-hidden="true"><i class="bi bi-bell-fill"></i></span>
            <div class="me-auto" style="min-width:0;">
                <div class="nl-title">{{ $item['title'] }}@if ($item['unread'])<span class="nl-new">New</span>@endif</div>
                @php $sub = trim(str_replace($repeated, '', ' '.$item['subtitle'])); @endphp
                @if ($sub !== '')
                    <div class="nl-sub">{{ $sub }}</div>
                @endif
                @if ($item['url'])<span class="visually-hidden">{{ $item['action'] }}</span>@endif
            </div>
            <span class="nl-side">
                <span title="{{ $item['at']->toDisplay()->format('M j, Y g:i A') }}">{{ $item['at']->diffForHumans() }}</span>
                @if ($item['url'])<i class="bi bi-chevron-right" aria-hidden="true"></i>@endif
            </span>
        </{{ $tag }}>
    @empty
        <p class="ob-muted text-center py-4 mb-0">No notifications yet. Stock alerts will show here.</p>
    @endforelse
</div>

<div class="mt-3 ob-pagination">{{ $notifications->links() }}</div>
