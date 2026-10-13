<x-dynamic-component :component="$layout" heading="Account Settings" subheading="Update your account details, change your password, or delete your account">

    <style>
        .fda-banner { background: #7A231D; border-radius: 20px; padding: 2.1rem 2.25rem; }
        .fda-banner .eyebrow { color: #F0B8AE; font-weight: 700; font-size: .82rem; letter-spacing: .04em; display: flex; align-items: center; gap: .4rem; }
        .fda-banner h1 { color: #fff; font-weight: 800; font-size: 1.9rem; margin: .3rem 0 .6rem; letter-spacing: -0.01em; }
        .fda-banner p { color: rgba(255,255,255,.82); max-width: 36rem; margin: 0; }
        .fda-panel { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.5rem; max-width: 46rem; }
        .fda-panel h2 { font-size: 1rem; font-weight: 800; margin-bottom: .25rem; display: flex; align-items: center; gap: .45rem; }
        .fda-panel h2 i { color: #A6322F; }
        .fda-panel .hint { color: #6B6862; font-size: .85rem; margin-bottom: 1rem; }
        .fda-btn { background: #7A231D; border: 0; color: #fff; border-radius: 10px; padding: .6rem 1.2rem; font-weight: 700; font-size: .88rem; }
        .fda-btn:hover { background: #611B16; color: #fff; }
    </style>

    <div class="fda-banner mb-4">
        <div class="eyebrow"><i class="bi bi-gear-fill"></i> ACCOUNT SETTINGS</div>
        <h1>Account Settings</h1>
        <p>Keep your details current and your account secure.</p>
    </div>

    @if (session('status') === 'profile-updated')
        <div class="alert alert-success" style="max-width:46rem;"><i class="bi bi-check-circle-fill"></i> Your details were saved.</div>
    @elseif (session('status') === 'password-updated')
        <div class="alert alert-success" style="max-width:46rem;"><i class="bi bi-check-circle-fill"></i> Your password was changed.</div>
    @endif

    <!-- Account details -->
    <div class="fda-panel mb-4">
        <h2><i class="bi bi-person-fill"></i> Account details</h2>
        <p class="hint">Your name and the email address you sign in with.</p>

        <form method="POST" action="{{ route('profile.update') }}">
            @csrf
            @method('PATCH')

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="name" class="form-label small fw-semibold">Full name</label>
                    <input id="name" name="name" type="text" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required autocomplete="name">
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="email" class="form-label small fw-semibold">Email</label>
                    <input id="email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" required autocomplete="username">
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="phone" class="form-label small fw-semibold">Phone</label>
                    <input id="phone" name="phone" type="text" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $user->phone) }}" autocomplete="tel">
                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="city" class="form-label small fw-semibold">City</label>
                    <input id="city" name="city" type="text" class="form-control @error('city') is-invalid @enderror" value="{{ old('city', $user->city) }}">
                    @error('city') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <button type="submit" class="fda-btn mt-3"><i class="bi bi-check-lg"></i> Save details</button>
        </form>
    </div>

    <!-- Password -->
    <div class="fda-panel mb-4">
        <h2><i class="bi bi-shield-lock-fill"></i> Change password</h2>
        <p class="hint">Use a long password that you do not use anywhere else.</p>

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            @method('PUT')

            <div class="mb-3">
                <label for="current_password" class="form-label small fw-semibold">Current password</label>
                <input id="current_password" name="current_password" type="password" class="form-control @error('current_password', 'updatePassword') is-invalid @enderror" autocomplete="current-password">
                @error('current_password', 'updatePassword') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="password" class="form-label small fw-semibold">New password</label>
                    <input id="password" name="password" type="password" class="form-control @error('password', 'updatePassword') is-invalid @enderror" autocomplete="new-password">
                    @error('password', 'updatePassword') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="password_confirmation" class="form-label small fw-semibold">Confirm new password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password">
                </div>
            </div>

            <button type="submit" class="fda-btn mt-3"><i class="bi bi-key-fill"></i> Change password</button>
        </form>
    </div>

    <!-- Delete account -->
    <div class="fda-panel" style="border-color:#F3C9C5;">
        <h2><i class="bi bi-exclamation-triangle-fill"></i> Delete account</h2>
        <p class="hint">This permanently removes your account, along with your donor card or the organization you manage, if you have one. Blood requests and donations are kept without your name. This cannot be undone.</p>

        <form method="POST" action="{{ route('profile.destroy') }}" onsubmit="return confirm('Delete your account permanently? This cannot be undone.');">
            @csrf
            @method('DELETE')

            <div class="mb-3" style="max-width:22rem;">
                <label for="delete_password" class="form-label small fw-semibold">Enter your password to confirm</label>
                <input id="delete_password" name="password" type="password" class="form-control @error('password', 'userDeletion') is-invalid @enderror" autocomplete="current-password">
                @error('password', 'userDeletion') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <button type="submit" class="btn btn-outline-danger fw-bold"><i class="bi bi-trash"></i> Delete my account</button>
        </form>
    </div>

</x-dynamic-component>
