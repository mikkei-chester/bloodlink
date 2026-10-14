<x-dynamic-component :component="$layout" heading="Account Settings" subheading="Update your account details, change your password, or delete your account">

    <style>
        .fda-head { display: flex; align-items: center; gap: .85rem; margin-bottom: 1.25rem; }
        .fda-head .ic { width: 46px; height: 46px; border-radius: 12px; background: #7A231D; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; flex-shrink: 0; }
        .fda-head h1 { font-weight: 800; font-size: 1.5rem; margin: 0; letter-spacing: -0.01em; color: #1C1C1E; }
        .fda-head p { color: #6B6862; font-size: .88rem; margin: .1rem 0 0; }
        .fda-panel { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.25rem 1.35rem; height: 100%; }
        .fda-panel h2 { font-size: 1rem; font-weight: 800; margin-bottom: .15rem; display: flex; align-items: center; gap: .45rem; color: #1C1C1E; }
        .fda-panel h2 i { color: #A6322F; }
        .fda-panel .hint { color: #6B6862; font-size: .82rem; margin-bottom: .9rem; }
        .fda-panel .form-label { font-size: .78rem; font-weight: 700; color: #4A4744; margin-bottom: .25rem; }
        .fda-btn { background: #7A231D; border: 0; color: #fff; border-radius: 10px; padding: .55rem 1.1rem; font-weight: 700; font-size: .86rem; }
        .fda-btn:hover { background: #611B16; color: #fff; }
        .fda-danger { background: #FFF8F7; border: 1px solid #F3C9C5; border-radius: 16px; padding: 1rem 1.35rem; }
        .fda-danger h2 { font-size: .95rem; font-weight: 800; margin: 0; color: #A6322F; display: flex; align-items: center; gap: .45rem; }
        .fda-danger p { color: #6B6862; font-size: .8rem; margin: .2rem 0 0; }
    </style>

    <div style="max-width: 68rem; margin: 0 auto;">

        <div class="fda-head">
            <div class="ic"><i class="bi bi-gear-fill"></i></div>
            <div>
                <h1>Account Settings</h1>
                <p>Keep your details current and your account secure.</p>
            </div>
        </div>

        @if (session('status') === 'avatar-updated')
            <div class="alert alert-success py-2"><i class="bi bi-check-circle-fill"></i> Your profile picture was updated.</div>
        @elseif (session('status') === 'avatar-removed')
            <div class="alert alert-success py-2"><i class="bi bi-check-circle-fill"></i> Your profile picture was removed.</div>
        @elseif (session('status') === 'profile-updated')
            <div class="alert alert-success py-2"><i class="bi bi-check-circle-fill"></i> Your details were saved.</div>
        @elseif (session('status') === 'password-updated')
            <div class="alert alert-success py-2"><i class="bi bi-check-circle-fill"></i> Your password was changed.</div>
        @endif

        <div class="row g-3 mb-3">

            <!-- Account details -->
            <div class="col-lg-6">
                <div class="fda-panel">
                    <h2><i class="bi bi-person-fill"></i> Account details</h2>
                    <p class="hint">Your name and the email address you sign in with.</p>

                    <div class="mb-3">@include('profile.partials.avatar-form')</div>

                    <form method="POST" action="{{ route('profile.update') }}">
                        @csrf
                        @method('PATCH')

                        <div class="row g-2">
                            <div class="col-12">
                                <label for="name" class="form-label">Full name</label>
                                <input id="name" name="name" type="text" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required autocomplete="name">
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label for="email" class="form-label">Email</label>
                                <input id="email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" required autocomplete="username">
                                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-sm-6">
                                <label for="phone" class="form-label">Phone</label>
                                <input id="phone" name="phone" type="text" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $user->phone) }}" autocomplete="tel">
                                @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-sm-6">
                                <label for="city" class="form-label">City</label>
                                <input id="city" name="city" type="text" class="form-control @error('city') is-invalid @enderror" value="{{ old('city', $user->city) }}">
                                @error('city') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <button type="submit" class="fda-btn mt-3"><i class="bi bi-check-lg"></i> Save details</button>
                    </form>
                </div>
            </div>

            <!-- Password -->
            <div class="col-lg-6">
                <div class="fda-panel">
                    <h2><i class="bi bi-shield-lock-fill"></i> Change password</h2>
                    <p class="hint">Use a long password that you do not use anywhere else.</p>

                    <form method="POST" action="{{ route('password.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="row g-2">
                            <div class="col-12">
                                <label for="current_password" class="form-label">Current password</label>
                                <input id="current_password" name="current_password" type="password" class="form-control @error('current_password', 'updatePassword') is-invalid @enderror" autocomplete="current-password">
                                @error('current_password', 'updatePassword') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label for="password" class="form-label">New password</label>
                                <input id="password" name="password" type="password" class="form-control @error('password', 'updatePassword') is-invalid @enderror" autocomplete="new-password">
                                @error('password', 'updatePassword') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label for="password_confirmation" class="form-label">Confirm new password</label>
                                <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password">
                            </div>
                        </div>

                        <button type="submit" class="fda-btn mt-3"><i class="bi bi-key-fill"></i> Change password</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Delete account -->
        <div class="fda-danger">
            <form method="POST" action="{{ route('profile.destroy') }}" class="row g-2 align-items-center" onsubmit="return confirm('Delete your account permanently? This cannot be undone.');">
                @csrf
                @method('DELETE')

                <div class="col-lg-6">
                    <h2><i class="bi bi-exclamation-triangle-fill"></i> Delete account</h2>
                    <p>Removes your account for good, with your donor card or organization if you have one. Requests and donations are kept without your name.</p>
                </div>
                <div class="col-sm-7 col-lg-4">
                    <input name="password" type="password" class="form-control @error('password', 'userDeletion') is-invalid @enderror" placeholder="Your password, to confirm" aria-label="Your password, to confirm" autocomplete="current-password">
                    @error('password', 'userDeletion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-sm-5 col-lg-2 d-grid">
                    <button type="submit" class="btn btn-outline-danger fw-bold"><i class="bi bi-trash"></i> Delete</button>
                </div>
            </form>
        </div>

    </div>

</x-dynamic-component>
