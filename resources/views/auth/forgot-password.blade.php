<x-guest-layout>
    <style>
        .fdd-forgot { min-height: 70vh; display: flex; align-items: center; justify-content: center; padding: 2rem 1rem; }
        .fdd-forgot-card { width: 100%; max-width: 440px; background: #fff; border: 1px solid var(--bl-border); border-radius: 20px; padding: 2.5rem 2.25rem; box-shadow: 0 12px 32px rgba(28,28,30,.06); }

        .fdd-forgot-logo { width: 60px; height: 60px; margin: 0 auto 1rem; border-radius: 16px; background: linear-gradient(135deg, #C85A54 0%, #7A231D 100%); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.6rem; }
        .fdd-forgot-eyebrow { color: #A6322F; font-weight: 700; font-size: .78rem; letter-spacing: .06em; text-align: center; text-transform: uppercase; }
        .fdd-forgot-card h1 { font-weight: 800; font-size: 1.5rem; text-align: center; color: var(--bl-text); letter-spacing: -0.01em; margin: .35rem 0 .6rem; }
        .fdd-forgot-desc { color: var(--bl-muted); font-size: .88rem; text-align: center; margin: 0 0 1.5rem; }

        .fdd-forgot-field { margin-bottom: 1.25rem; }
        .fdd-forgot-field label { display: block; font-size: .8rem; font-weight: 700; color: var(--bl-text-2); margin-bottom: .35rem; }
        .fdd-forgot-field .input-wrap { position: relative; }
        .fdd-forgot-field .input-wrap > i { position: absolute; left: .95rem; top: 50%; transform: translateY(-50%); color: #B8B3AC; font-size: .95rem; }
        .fdd-forgot-field input { width: 100%; border: 1px solid var(--bl-border-strong); border-radius: 10px; padding: .7rem 1rem .7rem 2.6rem; font-size: .9rem; color: var(--bl-text); }
        .fdd-forgot-field input::placeholder { color: #B8B3AC; }
        .fdd-forgot-field input:focus { outline: none; border-color: #7A231D; box-shadow: 0 0 0 3px rgba(122,35,29,.12); }
        .fdd-forgot-field input.is-invalid { border-color: var(--bl-crimson-accent); }
        .fdd-forgot-error { color: var(--bl-crimson-accent); font-size: .78rem; margin-top: .35rem; display: flex; align-items: center; gap: .3rem; }

        .fdd-forgot-btn { width: 100%; background: #7A231D; border: 0; color: #fff; border-radius: 10px; padding: .8rem 1rem; font-weight: 700; font-size: .92rem; display: inline-flex; align-items: center; justify-content: center; gap: .45rem; }
        .fdd-forgot-btn:hover { background: #611B16; color: #fff; }

        .fdd-forgot-status { background: #DFF3E6; color: #2F7B4C; border-radius: 10px; padding: .75rem 1rem; font-size: .83rem; font-weight: 600; margin-bottom: 1.25rem; display: flex; align-items: center; gap: .5rem; }
        .fdd-forgot-status { align-items: flex-start; }
        .fdd-forgot-status-more { display: block; font-weight: 500; margin-top: .25rem; }
        .fdd-forgot-btn:disabled { opacity: .7; }
        .fdd-forgot-back { display: flex; align-items: center; justify-content: center; gap: .35rem; margin-top: 1.25rem; font-size: .85rem; font-weight: 600; color: #7A231D; text-decoration: none; }
        .fdd-forgot-back:hover { color: #611B16; text-decoration: underline; }
    </style>

    <div class="fdd-forgot">
        <div class="fdd-forgot-card">

            <div class="fdd-forgot-logo"><x-brand-mark size="30" /></div>
            <p class="fdd-forgot-eyebrow">Blood Donation</p>
            <h1>Forgot your password?</h1>
            <p class="fdd-forgot-desc">
                No problem. Just let us know your email address and we'll send you a reset link so you can choose a new one.
            </p>

            <!-- Session Status -->
            @if (session('status'))
                <div class="fdd-forgot-status" role="status">
                    <i class="ph-fill ph-check-circle"></i>
                    <span>{{ session('status') }}
                        <span class="fdd-forgot-status-more">The link works for {{ (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire') }} minutes. Nothing after a few minutes? Check your spam folder, or send it again.</span>
                    </span>
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" id="forgotForm">
                @csrf

                <!-- Email Address -->
                <div class="fdd-forgot-field">
                    <label for="email">Email address</label>
                    <div class="input-wrap">
                        <i class="ph ph-envelope-simple"></i>
                        <input id="email" type="email" name="email" value="{{ old('email') }}"
                               placeholder="you@example.com" required autofocus
                               class="{{ $errors->has('email') ? 'is-invalid' : '' }}">
                    </div>
                    @error('email')
                        <p class="fdd-forgot-error"><i class="ph ph-warning-circle"></i> {{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="fdd-forgot-btn" id="forgotSubmit">
                    <i class="ph ph-paper-plane-tilt"></i> <span>Email Password Reset Link</span>
                </button>
            </form>

            <a href="{{ route('login') }}" class="fdd-forgot-back">
                <i class="ph ph-arrow-left"></i> Back to login
            </a>

        </div>
    </div>

    @push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        // Show that the request is on its way, and stop a second click sending a second email.
        document.getElementById('forgotForm').addEventListener('submit', () => {
            const button = document.getElementById('forgotSubmit');
            button.disabled = true;
            button.querySelector('span').textContent = 'Sending…';
        });
    </script>
    @endpush
</x-guest-layout>