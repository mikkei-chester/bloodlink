{{--
    "How the app works": a sheet that names each tab of the phone tab bar (partials.app-tabbar) and
    what it is for. resources/js/app.js opens it by itself once per device, the first time someone
    signs in to the installed app, and again whenever "How the app works" in the menu is tapped.
    Nothing is sent anywhere; the "seen" mark lives in this browser only.

    @include('partials.app-welcome', ['portal' => 'member'])
--}}
@php
    $steps = match ($portal) {
        'organization' => [
            ['ph-squares-four', 'Home', 'What needs you today: requests waiting for a priority, low stock, bags about to expire.'],
            ['ph-clipboard-text', 'Requests', 'Set each request\'s priority, then release bags to it. The red number is how many wait for you.'],
            ['ph-drop-half', 'Stock', 'Bags on hand by type. Record intake, log a dispatch, or call donors when a type runs low.'],
            ['ph-megaphone', 'Drives', 'Post a drive, see who signed up, and check donors in by scanning their QR code.'],
            ['ph-dots-three-circle', 'More', 'Everything else: notifications, reports, the activity log, staff and settings.'],
        ],
        'admin' => [
            ['ph-squares-four', 'Home', 'What is waiting for review, stock alerts across organizations, and system health.'],
            ['ph-buildings', 'Orgs', 'Approve or reject hospitals and blood banks that applied. The red number is how many wait.'],
            ['ph-user-check', 'Donors', 'Check and approve donor cards.'],
            ['ph-users', 'Users', 'Find any account and see what it has done.'],
            ['ph-dots-three-circle', 'More', 'Notifications, the audit log and your account.'],
        ],
        default => [
            ['ph-squares-four', 'Home', 'When you can give blood next, your requests, and drives coming up.'],
            ['ph-calendar-heart', 'Drives', 'Find a blood drive near you and sign up, so the organizer expects you.'],
            ['ph-heartbeat', 'Help', 'People who need your blood type now. Offer to give, and the blood bank contacts you.'],
            ['ph-drop', 'Request', 'Ask a blood bank for blood for you or someone you care for, and follow its progress.'],
            ['ph-dots-three-circle', 'More', 'Your donation history, activity, donor card, profile and settings.'],
        ],
    };
@endphp
<div class="app-welcome" id="appWelcome" role="dialog" aria-modal="true" aria-labelledby="appWelcomeTitle" hidden>
    <div class="app-welcome-sheet">
        <h2 class="app-welcome-title" id="appWelcomeTitle">How the app works</h2>
        <p class="app-welcome-lead">Everything you need is in the bar at the bottom of the screen.</p>
        <ol class="app-welcome-steps">
            @foreach ($steps as [$icon, $label, $text])
                <li>
                    <span class="app-welcome-icon" aria-hidden="true"><i class="ph {{ $icon }}"></i></span>
                    <span><strong>{{ $label }}</strong>{{ $text }}</span>
                </li>
            @endforeach
        </ol>
        <p class="app-welcome-tip"><i class="ph ph-bell" aria-hidden="true"></i> The bell at the top shows anything new for you. On other pages, <i class="ph ph-caret-left" aria-hidden="true"></i> at the top takes you back.</p>
        <button type="button" class="btn btn-primary w-100 app-welcome-done" data-app-welcome-close>Got it</button>
    </div>
</div>
