<x-guest-layout>
    <style>        .fdd-auth { min-height: 70vh; display: flex; align-items: center; justify-content: center; padding: 2rem 1rem; }
        .fdd-auth-card { width: 100%; max-width: 440px; background: #fff; border: 1px solid var(--bl-border); border-radius: 20px; padding: 2.5rem 2.25rem; box-shadow: 0 12px 32px rgba(28,28,30,.06); }

        .fdd-auth-logo { width: 60px; height: 60px; margin: 0 auto 1rem; border-radius: 16px; background: linear-gradient(135deg, #C85A54 0%, #7A231D 100%); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.6rem; }
        .fdd-auth-eyebrow { color: #A6322F; font-weight: 700; font-size: .78rem; letter-spacing: .06em; text-align: center; text-transform: uppercase; }
        .fdd-auth-card h1 { font-weight: 800; font-size: 1.5rem; text-align: center; color: var(--bl-text); letter-spacing: -0.01em; margin: .35rem 0 .6rem; }
        .fdd-auth-desc { color: var(--bl-muted); font-size: .88rem; text-align: center; margin: 0 0 1.5rem; }

        .fdd-auth-field { margin-bottom: 1.25rem; }
        .fdd-auth-field label { display: block; font-size: .8rem; font-weight: 700; color: var(--bl-text-2); margin-bottom: .35rem; }
        .fdd-auth-field .input-wrap { position: relative; }
        .fdd-auth-field .input-wrap > i { position: absolute; left: .95rem; top: 50%; transform: translateY(-50%); color: #B8B3AC; font-size: .95rem; pointer-events: none; }
        .fdd-auth-field input { width: 100%; border: 1px solid var(--bl-border-strong); border-radius: 10px; padding: .7rem 1rem .7rem 2.6rem; font-size: .9rem; color: var(--bl-text); }
        .fdd-auth-field input::placeholder { color: #B8B3AC; }
        .fdd-auth-field input:focus { outline: none; border-color: #7A231D; box-shadow: 0 0 0 3px rgba(122,35,29,.12); }
        .fdd-auth-field input.is-invalid { border-color: var(--bl-crimson-accent); }
        .fdd-auth-error { color: var(--bl-crimson-accent); font-size: .78rem; margin-top: .35rem; display: flex; align-items: center; gap: .3rem; }

        .fdd-auth-btn { width: 100%; background: #7A231D; border: 0; color: #fff; border-radius: 10px; padding: .8rem 1rem; font-weight: 700; font-size: .92rem; display: inline-flex; align-items: center; justify-content: center; gap: .45rem; }
        .fdd-auth-btn:hover { background: #611B16; color: #fff; }

        .fdd-auth-status { background: #DFF3E6; color: #2F7B4C; border-radius: 10px; padding: .75rem 1rem; font-size: .83rem; font-weight: 600; margin-bottom: 1.25rem; display: flex; align-items: center; gap: .5rem; }
        .fdd-auth-actions { display: flex; flex-direction: column; gap: .75rem; margin-top: .25rem; }
        .fdd-auth-actions .fdd-auth-btn { width: 100%; }
        .fdd-auth-btn-secondary { width: 100%; background: #fff; border: 1px solid var(--bl-border-strong); color: var(--bl-text-2); border-radius: 10px; padding: .75rem 1rem; font-weight: 600; font-size: .88rem; display: inline-flex; align-items: center; justify-content: center; gap: .4rem; }
        .fdd-auth-btn-secondary:hover { background: #F7F4F1; color: var(--bl-text-2); }
        .fdd-auth-field .toggle-pass { position: absolute; right: .9rem; top: 50%; transform: translateY(-50%); background: none; border: 0; color: #B8B3AC; font-size: .95rem; padding: 0; cursor: pointer; }
        .fdd-auth-field .toggle-pass:hover { color: #7A231D; }
    </style>

    <div class="fdd-auth">
        <div class="fdd-auth-card">

            <div class="fdd-auth-logo"><i class="ph ph-envelope-open"></i></div>
            <p class="fdd-auth-eyebrow">Almost there</p>
            <h1>Confirm your email first</h1>
            <p class="fdd-auth-desc">
                @if (auth()->user()->isOrganizationAccount())
                    Your organization can be approved once you open the link we emailed to
                @else
                    To post a request, offer to help, sign up for a drive or submit a donor card, open the link we emailed to
                @endif
                <strong>{{ auth()->user()->email }}</strong>. It can take a minute to arrive; check your spam folder too.
            </p>

            @if (session('status') == 'verification-link-sent')
                <div class="fdd-auth-status">
                    <i class="ph-fill ph-check-circle"></i> A new link is on its way to {{ auth()->user()->email }}.
                </div>
            @elseif (session('status') == 'verification-link-failed')
                <div class="fdd-auth-status" role="alert">
                    <i class="ph-fill ph-warning-circle"></i> We could not send the email just now. Please try again in a few minutes; the BloodLink team has been told.
                </div>
            @endif

            <div class="fdd-auth-actions">
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button type="submit" class="fdd-auth-btn">
                        <i class="ph ph-paper-plane-tilt"></i> Send a new link
                    </button>
                </form>

                <a href="{{ auth()->user()->homeUrl() }}" class="fdd-auth-btn-secondary text-decoration-none">
                    <i class="ph ph-arrow-left"></i> Back to BloodLink
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="fdd-auth-btn-secondary">
                        <i class="ph ph-sign-out"></i> Log Out
                    </button>
                </form>
            </div>

        </div>
    </div>
</x-guest-layout>