{{--
    Top bar for phones (hidden from 768px up, where the sidebar is always shown).
    The menu button opens the layout's sidebar (#appSidebar) as a drawer; the bell leads to the
    portal's notifications page. Each signed-in layout includes it:

    @include('partials.app-topbar', ['homeUrl' => route('dashboard'), 'notificationsUrl' => route('ui.activity-log')])
--}}
@php $unread = $unreadNotificationCount ?? 0; @endphp
<header class="app-topbar d-md-none">
    <button type="button" class="app-topbar-btn" data-bs-toggle="offcanvas" data-bs-target="#appSidebar" aria-controls="appSidebar" aria-label="Open menu">
        <i class="ph ph-list" aria-hidden="true"></i>
    </button>
    <a href="{{ $homeUrl }}" class="app-topbar-brand">
        <x-brand-mark size="26" /> BLOODLINK
    </a>
    <a href="{{ $notificationsUrl }}" class="app-topbar-btn" aria-label="Notifications{{ $unread > 0 ? ', ' . $unread . ' unread' : '' }}">
        <i class="ph ph-bell" aria-hidden="true"></i>
        @if ($unread > 0)
            <span class="app-topbar-badge" aria-hidden="true">{{ $unread > 99 ? '99+' : $unread }}</span>
        @endif
    </a>
</header>
