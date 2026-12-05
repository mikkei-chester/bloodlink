{{--
    Shown on every signed-in page until the account's email is confirmed (User implements MustVerifyEmail).
    Included by the three signed-in layouts and the organization application page.
    The three dashboards include it themselves (['inline' => true], under their header band), so the layouts skip
    it there: on phones the band continues the top bar, and a banner above it would cut the two apart.
--}}
@php $onDashboard = request()->routeIs('dashboard', 'organization.dashboard', 'admin.dashboard'); @endphp
@auth
    @if (! auth()->user()->hasVerifiedEmail() && (($inline ?? false) || ! $onDashboard))
        <div class="alert alert-warning verify-banner d-flex flex-wrap align-items-center gap-2 mb-3" role="status">
            <i class="ph-fill ph-envelope-simple" aria-hidden="true"></i>
            <span class="verify-banner-text flex-grow-1">
                @if (session('status') === 'verification-link-sent')
                    A new link is on its way to <strong>{{ auth()->user()->email }}</strong>.
                @elseif (session('status') === 'verification-link-failed')
                    <strong>We could not send the email just now.</strong> Please try again in a few minutes; the BloodLink team has been told.
                @else
                    Please confirm your email: open the link we sent to <strong>{{ auth()->user()->email }}</strong>.
                @endif
                {{-- A donor card sent with the sign-up form is already in, so the banner stops asking for one. --}}
                {{ auth()->user()->isOrganizationAccount()
                    ? 'Your organization can be approved once you do.'
                    : (auth()->user()->donorProfile
                        ? 'Until then you cannot post a request, offer to help or sign up for a drive.'
                        : 'Until then you cannot post a request, offer to help, sign up for a drive or submit a donor card.') }}
            </span>
            <form method="POST" action="{{ route('verification.send') }}" class="m-0">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-dark">Send a new link</button>
            </form>
        </div>
    @endif
@endauth
