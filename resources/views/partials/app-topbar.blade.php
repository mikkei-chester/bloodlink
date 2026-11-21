{{--
    Top bar for phones (hidden from 768px up, where the sidebar is always shown).
    On the home page it shows the logo; on every other page a Back button leads the way out, because the
    installed app has no browser Back button on iPhones (resources/js/app.js goes back through the
    history when there is one, otherwise the link opens the home page). The bell leads to the portal's
    notifications page. The full menu opens from "More" in the tab bar (partials.app-tabbar).
    Each signed-in layout includes it:

    @include('partials.app-topbar', ['homeUrl' => route('dashboard'), 'notificationsUrl' => route('ui.activity-log')])
--}}
@php
    $unread = $unreadNotificationCount ?? 0;
    $onHome = url()->current() === $homeUrl;
@endphp
<header class="app-topbar d-md-none">
    @unless ($onHome)
        <a href="{{ $homeUrl }}" class="app-topbar-btn" data-app-back aria-label="Back">
            <i class="ph ph-caret-left" aria-hidden="true"></i>
        </a>
    @endunless
    <a href="{{ $homeUrl }}" class="app-topbar-brand {{ $onHome ? 'ps-2' : '' }}">
        <x-brand-mark size="26" /> BLOODLINK
    </a>
    <a href="{{ $notificationsUrl }}" class="app-topbar-btn" aria-label="Notifications{{ $unread > 0 ? ', ' . $unread . ' unread' : '' }}">
        <i class="ph ph-bell" aria-hidden="true"></i>
        @if ($unread > 0)
            <span class="app-topbar-badge" aria-hidden="true">{{ $unread > 99 ? '99+' : $unread }}</span>
        @endif
    </a>
</header>
