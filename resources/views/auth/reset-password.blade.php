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
        .fdd-auth-rules { list-style: none; padding: 0; margin: .5rem 0 0; font-size: .78rem; color: #6B6660; }
        .fdd-auth-rules li { display: flex; align-items: center; gap: .4rem; }
        .fdd-auth-rules li.ok { color: #2F7B4C; }
    </style>

    <div class="fdd-auth">
        <div class="fdd-auth-card">

            {{-- A staff invitation is the same link with welcome=1 (StaffInvitation): they never had a
                 password, so the page says "choose", as the email does. It only changes the wording. --}}
            @php $welcome = $request->boolean('welcome') || old('welcome'); @endphp

            <div class="fdd-auth-logo"><i class="ph ph-lock-key"></i></div>
            <p class="fdd-auth-eyebrow">Blood Donation</p>
            @if ($welcome)
                <h1>Choose your password</h1>
                <p class="fdd-auth-desc">Choose a password for your new BloodLink account. You will sign in with this email and password.</p>
            @else
                <h1>Reset your password</h1>
                <p class="fdd-auth-desc">Choose a new password for your account to get back to saving lives.</p>
            @endif

            <form method="POST" action="{{ route('password.store') }}">
                @csrf

                <!-- Password Reset Token -->
                <input type="hidden" name="token" value="{{ $request->route('token') }}">
                @if ($welcome)
                    <input type="hidden" name="welcome" value="1">
                @endif

                <!-- Email Address -->
                <div class="fdd-auth-field">
                    <label for="email">Email address</label>
                    <div class="input-wrap">
                        <i class="ph ph-envelope-simple"></i>
                        <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}"
                               placeholder="you@example.com" required autofocus autocomplete="username"
                               class="{{ $errors->has('email') ? 'is-invalid' : '' }}">
                    </div>
                    @error('email')
                        <p class="fdd-auth-error"><i class="ph ph-warning-circle"></i> {{ $message }}</p>
                    @enderror
                </div>

                <!-- New Password -->
                <div class="fdd-auth-field">
                    <label for="password">{{ $welcome ? 'Password' : 'New password' }}</label>
                    <div class="input-wrap">
                        <i class="ph ph-lock"></i>
                        <input id="password" type="password" name="password" placeholder="{{ $welcome ? 'Create a password' : 'Create a new password' }}"
                               required autocomplete="new-password" aria-describedby="pwRules"
                               class="{{ $errors->has('password') ? 'is-invalid' : '' }}">
                        <button type="button" class="toggle-pass" data-toggle="password" aria-label="Show password"><i class="ph ph-eye"></i></button>
                    </div>
                    {{-- The same rule as register (Password::defaults() in AppServiceProvider). --}}
                    <ul class="fdd-auth-rules" id="pwRules">
                        <li data-rule="length"><i class="ph ph-circle"></i> At least 8 characters</li>
                        <li data-rule="case"><i class="ph ph-circle"></i> An upper case and a lower case letter</li>
                        <li data-rule="number"><i class="ph ph-circle"></i> A number</li>
                    </ul>
                    @error('password')
                        <p class="fdd-auth-error"><i class="ph ph-warning-circle"></i> {{ $message }}</p>
                    @enderror
                </div>

                <!-- Confirm Password -->
                <div class="fdd-auth-field">
                    <label for="password_confirmation">{{ $welcome ? 'Confirm password' : 'Confirm new password' }}</label>
                    <div class="input-wrap">
                        <i class="ph ph-lock"></i>
                        <input id="password_confirmation" type="password" name="password_confirmation"
                               placeholder="{{ $welcome ? 'Repeat your password' : 'Repeat your new password' }}" required autocomplete="new-password"
                               class="{{ $errors->has('password_confirmation') ? 'is-invalid' : '' }}">
                        <button type="button" class="toggle-pass" data-toggle="password_confirmation" aria-label="Show password"><i class="ph ph-eye"></i></button>
                    </div>
                    @error('password_confirmation')
                        <p class="fdd-auth-error"><i class="ph ph-warning-circle"></i> {{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="fdd-auth-btn">
                    <i class="ph ph-check"></i> {{ $welcome ? 'Save password' : 'Reset Password' }}
                </button>
            </form>

        </div>
    </div>

    @push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        document.querySelectorAll('[data-toggle]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = document.getElementById(btn.dataset.toggle);
                const icon = btn.querySelector('i');
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                icon.className = show ? 'ph ph-eye-slash' : 'ph ph-eye';
            });
        });

        // Tick each rule as the new password meets it.
        const password = document.getElementById('password');
        const rules = {
            length: (v) => v.length >= 8,
            case: (v) => /[a-z]/.test(v) && /[A-Z]/.test(v),
            number: (v) => /\d/.test(v),
        };
        password.addEventListener('input', () => {
            document.querySelectorAll('#pwRules [data-rule]').forEach((li) => {
                const ok = rules[li.dataset.rule](password.value);
                li.classList.toggle('ok', ok);
                li.querySelector('i').className = ok ? 'ph-fill ph-check-circle' : 'ph ph-circle';
            });
        });
    </script>
    @endpush
</x-guest-layout>