{{--
    Tab bar along the bottom of the screen on phones (hidden from 768px up, where the sidebar shows).
    The four places each portal uses most, with the sidebar's attention counts, and "More", which opens
    the full menu (#appSidebar) as a drawer. Each signed-in layout includes it with its portal:

    @include('partials.app-tabbar', ['portal' => 'member'])

    Counts come from the layout's sidebar composer. Keep the tabs a subset of the sidebar, never a new place.
--}}
@php
    $tabs = match ($portal) {
        'organization' => [
            ['Home', 'ph-squares-four', route('organization.dashboard'), request()->routeIs('organization.dashboard'), 0],
            ['Requests', 'ph-clipboard-text', route('organization.requests.index'), request()->routeIs('organization.requests.*'), $pendingRequestCount ?? 0],
            ['Stock', 'ph-drop-half', route('organization.stock.index'), request()->routeIs('organization.stock.*'), $lowStockCount ?? 0],
            ['Drives', 'ph-megaphone', route('organization.drives.index'), request()->routeIs('organization.drives.index', 'organization.drives.create', 'organization.drives.show', 'organization.checkin'), 0],
        ],
        'admin' => [
            ['Home', 'ph-squares-four', route('admin.dashboard'), request()->routeIs('admin.dashboard'), 0],
            ['Orgs', 'ph-buildings', route('admin.organizations.index'), request()->routeIs('admin.organizations.*'), $pendingOrgCount ?? 0],
            ['Donors', 'ph-user-check', route('admin.donors.index'), request()->routeIs('admin.donors.*'), $pendingDonorCount ?? 0],
            ['Users', 'ph-users', route('admin.users.index'), request()->routeIs('admin.users.*'), 0],
        ],
        default => [
            ['Home', 'ph-squares-four', route('dashboard'), request()->routeIs('dashboard'), 0],
            ['Drives', 'ph-calendar-heart', route('ui.findDonationDrive'), request()->routeIs('ui.findDonationDrive', 'ui.donationDriveDetails'), 0],
            ['Help', 'ph-heartbeat', route('requests.index'), request()->routeIs('requests.index'), 0],
            ['Request', 'ph-drop', route('ui.request-donation'), request()->routeIs('ui.request-donation', 'ui.my-requests'), 0],
        ],
    };
    $onTab = collect($tabs)->contains(fn ($tab) => $tab[3]);
@endphp
<nav class="app-tabbar d-md-none" aria-label="Main">
    @foreach ($tabs as [$label, $icon, $url, $active, $count])
        <a href="{{ $url }}" class="app-tab {{ $active ? 'active' : '' }}" @if ($active) aria-current="page" @endif>
            <span class="app-tab-icon">
                <i class="{{ $active ? 'ph-fill' : 'ph' }} {{ $icon }}" aria-hidden="true"></i>
                @if ($count > 0)
                    <span class="app-tab-badge" aria-hidden="true">{{ $count > 99 ? '99+' : $count }}</span>
                @endif
            </span>
            <span class="app-tab-label">{{ $label }}@if ($count > 0)<span class="visually-hidden">, {{ $count }} waiting</span>@endif</span>
        </a>
    @endforeach
    <button type="button" class="app-tab {{ $onTab ? '' : 'active' }}" data-bs-toggle="offcanvas" data-bs-target="#appSidebar" aria-controls="appSidebar">
        <span class="app-tab-icon"><i class="{{ $onTab ? 'ph' : 'ph-fill' }} ph-dots-three-circle" aria-hidden="true"></i></span>
        <span class="app-tab-label">More</span>
    </button>
</nav>
