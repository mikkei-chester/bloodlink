<x-dynamic-component :component="$layout" heading="Sign-in history" subheading="When your account was signed in to, and who tried and failed">

    @include('organization.partials.ui')

    <div class="ob" style="max-width: 62rem; margin: 0 auto;">

        <a href="{{ route('profile.edit') }}" class="ob-back"><i class="ph ph-arrow-left"></i> Account settings</a>

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">Your account</div>
                <h1>Sign-in history</h1>
                <p class="ob-head-sub">
                    @if ($summary['last'])
                        Last signed in {{ $summary['last']->toDisplay()->format('M j, Y \a\t g:i A') }}.
                    @else
                        No sign-in recorded yet.
                    @endif
                    Kept for {{ $days }} days.
                </p>
            </div>
        </div>

        @include('partials.sign-in-summary')

        @if ($summary['failed'] + $summary['locked'] > 0)
            <div class="alert alert-warning py-2">
                <i class="ph-fill ph-warning"></i>
                Someone entered the wrong password for your account {{ $summary['failed'] + $summary['locked'] }} time{{ $summary['failed'] + $summary['locked'] === 1 ? '' : 's' }} in the last 30 days. If that was not you, <a href="{{ route('profile.edit') }}">change your password</a>.
            </div>
        @endif

        <div class="ob-panel">
            @include('partials.sign-in-table', ['showAccount' => false])
        </div>

        <p class="ob-muted mt-2 mb-0">An IP address and a short device name (such as "Chrome on Windows") are kept with each attempt. Never the password.</p>

        <div class="mt-3 ob-pagination">{{ $events->links() }}</div>
    </div>

</x-dynamic-component>
