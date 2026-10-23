{{--
    A staff account's notifications, newest first, for the organization and admin Notifications pages.
    Expects $items (title, subtitle, at, unread, url, action) and $notifications (the paginator).
--}}
<style>
    .nl-item { display: flex; align-items: flex-start; gap: .8rem; padding: .7rem 0; border-bottom: 1px solid var(--bl-border); }
    .nl-item:last-child { border-bottom: 0; }
    .nl-icon { width: 34px; height: 34px; border-radius: 9px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; background: var(--bl-crimson-tint); color: var(--bl-crimson); }
    .nl-title { font-weight: 700; font-size: .9rem; color: var(--bl-text); }
    .nl-sub { color: var(--bl-text-2); font-size: .84rem; }
    .nl-time { flex-shrink: 0; color: var(--bl-muted); font-size: .8rem; white-space: nowrap; }
    .nl-new { display: inline-block; margin-left: .35rem; font-size: .66rem; font-weight: 700; padding: .1rem .45rem; border-radius: 999px; background: var(--bl-crimson); color: #fff; vertical-align: 1px; }
</style>

<div class="ob-panel">
    @forelse ($items as $item)
        <div class="nl-item">
            <span class="nl-icon"><i class="bi bi-bell-fill"></i></span>
            <div class="me-auto" style="min-width:0;">
                <div class="nl-title">{{ $item['title'] }}@if ($item['unread'])<span class="nl-new">New</span>@endif</div>
                @if ($item['subtitle'] !== '')
                    <div class="nl-sub">{{ $item['subtitle'] }}</div>
                @endif
                @if ($item['url'])
                    <a href="{{ $item['url'] }}" class="ob-link" style="font-size:.82rem;">{{ $item['action'] }}</a>
                @endif
            </div>
            <span class="nl-time" title="{{ $item['at']->toDisplay()->format('M j, Y g:i A') }}">{{ $item['at']->diffForHumans() }}</span>
        </div>
    @empty
        <p class="ob-muted text-center py-4 mb-0">No notifications yet. Stock alerts will show here.</p>
    @endforelse
</div>

<div class="mt-3 ob-pagination">{{ $notifications->links() }}</div>
