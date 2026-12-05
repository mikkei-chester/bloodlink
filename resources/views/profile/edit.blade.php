<x-dynamic-component :component="$layout" heading="Account Settings" subheading="Update your account details, change your password, or delete your account">

    <style>
        .fda-head { display: flex; align-items: center; gap: .85rem; margin-bottom: 1.25rem; }
        .fda-head .ic { width: 46px; height: 46px; border-radius: 12px; background: var(--bl-crimson); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; flex-shrink: 0; }
        .fda-head h1 { font-weight: 800; font-size: 1.5rem; margin: 0; letter-spacing: -0.01em; color: var(--bl-text); }
        .fda-head p { color: var(--bl-muted); font-size: .88rem; margin: .1rem 0 0; }
        .fda-panel { background: #fff; border: 1px solid var(--bl-border); border-radius: 16px; padding: 1.25rem 1.35rem; height: 100%; }
        .fda-panel h2 { font-size: 1rem; font-weight: 800; margin-bottom: .15rem; display: flex; align-items: center; gap: .45rem; color: var(--bl-text); }
        .fda-panel h2 i { color: var(--bl-crimson-accent); }
        .fda-panel .hint { color: var(--bl-muted); font-size: .82rem; margin-bottom: .9rem; }
        .fda-panel .form-label { font-size: .78rem; font-weight: 700; color: var(--bl-text-2); margin-bottom: .25rem; }
        .fda-btn { background: var(--bl-crimson); border: 0; color: #fff; border-radius: 10px; padding: .55rem 1.1rem; font-weight: 700; font-size: .86rem; }
        .fda-btn:hover { background: var(--bl-crimson-hover); color: #fff; }
        .fda-danger { background: var(--bl-inset); border: 1px solid var(--bl-crimson-tint); border-radius: 16px; padding: 1rem 1.35rem; }
        .fda-danger h2 { font-size: .95rem; font-weight: 800; margin: 0; color: var(--bl-crimson); display: flex; align-items: center; gap: .45rem; }
        .fda-danger p { color: var(--bl-muted); font-size: .8rem; margin: .2rem 0 0; }
        /* Appearance */
        .ap-group { border: 0; padding: 0; margin: 0 0 1rem; }
        .ap-group legend { font-size: .78rem; font-weight: 700; color: var(--bl-text-2); margin-bottom: .4rem; float: none; width: auto; }
        .ap-choices { display: flex; flex-wrap: wrap; gap: .5rem; }
        .ap-choice { position: relative; margin: 0; cursor: pointer; }
        .ap-choice input { position: absolute; opacity: 0; pointer-events: none; }
        .ap-choice .face { display: flex; align-items: center; gap: .55rem; min-width: 7.5rem; padding: .6rem .8rem; border: 1.5px solid var(--bl-border-strong); border-radius: 12px; background: #fff; color: var(--bl-text); font-weight: 600; font-size: .86rem; }
        .ap-choice input:checked + .face { border-color: var(--bl-crimson); box-shadow: 0 0 0 3px rgba(122,35,29,.12); }
        .ap-choice input:focus-visible + .face { outline: 3px solid var(--bl-crimson); outline-offset: 2px; }
        .ap-choice .tick { margin-left: auto; color: var(--bl-crimson); visibility: hidden; }
        .ap-choice input:checked + .face .tick { visibility: visible; }
        .ap-aa { font-weight: 800; color: var(--bl-crimson); line-height: 1; }
        .ap-swatch { width: 26px; height: 26px; border-radius: 7px; flex-shrink: 0; position: relative; box-shadow: inset 0 0 0 1px rgba(0,0,0,.08); }
        .ap-swatch::after { content: ""; position: absolute; left: 5px; right: 5px; top: 10px; height: 6px; border-radius: 3px; background: var(--bl-page); }
        .ap-toggle { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; padding: .7rem 0; border-top: 1px solid var(--bl-border); }
        .ap-toggle .t { font-weight: 700; font-size: .88rem; color: var(--bl-text); }
        .ap-toggle .d { color: var(--bl-muted); font-size: .8rem; }
        .ap-toggle.form-switch { padding-left: 0; min-height: 0; }
        .ap-toggle .form-check-input { float: none; width: 2.6em; height: 1.4em; margin: 0; flex-shrink: 0; cursor: pointer; }
        .ap-toggle .form-check-input:checked { background-color: var(--bl-crimson); border-color: var(--bl-crimson); }
        /* Install BloodLink (profile.partials.install-app): only the message for the current state shows */
        #installApp .in-state { display: none; }
        #installApp[data-install-state="installable"] [data-for="installable"],
        #installApp[data-install-state="ios"] [data-for="ios"],
        #installApp[data-install-state="installed"] [data-for="installed"],
        #installApp[data-install-state="done"] [data-for="done"],
        #installApp[data-install-state="other"] [data-for="other"] { display: flex; }
        #installApp .in-note { align-items: flex-start; gap: .55rem; margin: 0; font-size: .86rem; color: var(--bl-text-2); }
        #installApp .in-note i { margin-top: .15rem; color: var(--bl-muted); }
        #installApp .in-ok i { color: #2E7D42; }
    </style>

    <div style="max-width: 68rem; margin: 0 auto;">

        <div class="fda-head">
            <div class="ic"><i class="ph ph-gear"></i></div>
            <div>
                <h1>Account Settings</h1>
                <p>Keep your details current and your account secure.</p>
            </div>
        </div>

        @if (session('status') === 'avatar-updated')
            <div class="alert alert-success py-2"><i class="ph-fill ph-check-circle"></i> Your profile picture was updated.</div>
        @elseif (session('status') === 'avatar-removed')
            <div class="alert alert-success py-2"><i class="ph-fill ph-check-circle"></i> Your profile picture was removed.</div>
        @elseif (session('status') === 'profile-updated')
            <div class="alert alert-success py-2"><i class="ph-fill ph-check-circle"></i> Your details were saved.</div>
        @elseif (session('status') === 'password-updated')
            <div class="alert alert-success py-2"><i class="ph-fill ph-check-circle"></i> Your password was changed.</div>
        @elseif (session('status') === 'appearance-updated')
            <div class="alert alert-success py-2"><i class="ph-fill ph-check-circle"></i> Your appearance settings were saved.</div>
        @elseif (session('status') === 'notifications-updated')
            <div class="alert alert-success py-2"><i class="ph-fill ph-check-circle"></i> Your notification settings were saved.</div>
        @endif

        <div class="row g-3 mb-3">

            <!-- Account details -->
            <div class="col-lg-6">
                <div class="fda-panel">
                    <h2><i class="ph ph-user"></i> Account details</h2>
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
                                <input id="city" name="city" type="text" class="form-control @error('city') is-invalid @enderror" value="{{ old('city', $user->city) }}" list="ph-places" autocomplete="address-level2">
                                @include('partials.place-options')
                                @error('city') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <button type="submit" class="fda-btn mt-3"><i class="ph ph-check"></i> Save details</button>
                    </form>
                </div>
            </div>

            <!-- Password -->
            <div class="col-lg-6">
                <div class="fda-panel">
                    <h2><i class="ph ph-lock-key"></i> Change password</h2>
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

                        <button type="submit" class="fda-btn mt-3"><i class="ph ph-key"></i> Change password</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Sign-in history -->
        <div class="fda-panel mb-3 d-flex align-items-center justify-content-between gap-3 flex-wrap" style="height:auto;">
            <div>
                <h2><i class="ph ph-sign-in"></i> Sign-in history</h2>
                <p class="hint mb-0">See when your account was signed in to, from which device, and whether anyone entered the wrong password.</p>
            </div>
            <a href="{{ route('profile.sign-ins') }}" class="fda-btn text-decoration-none">View history</a>
        </div>

        <!-- Notifications -->
        <div class="fda-panel mb-3" style="height:auto;">
            <form method="POST" action="{{ route('profile.notifications.update') }}">
                @csrf
                @method('PATCH')
                <div class="ap-toggle form-switch" style="border-top:0; padding-top:0;">
                    <label for="ntEmail">
                        <span class="d-flex align-items-center gap-2" style="font-size:1rem; font-weight:800; color:var(--bl-text);"><i class="ph ph-envelope-simple" style="color:var(--bl-crimson-accent);"></i> Email me notifications</span>
                        <span class="d d-block">Request updates, drive reminders and calls for donors also go to {{ $user->email }}, not only to the bell in BloodLink.</span>
                    </label>
                    <input type="hidden" name="email_notifications" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="ntEmail" name="email_notifications" value="1" @checked($user->email_notifications ?? true)>
                </div>
                @if ($user->isMember())
                    <div class="ap-toggle form-switch">
                        <label for="ntDrives">
                            <span class="t d-block">Tell me about new drives in my city</span>
                            <span class="d d-block">When a blood bank posts a donation drive in {{ $user->city ?: 'your city' }} and your donor card's blood type can give, BloodLink lets you know once. Reminders for drives you signed up for still come.</span>
                        </label>
                        <input type="hidden" name="drive_announcements" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="ntDrives" name="drive_announcements" value="1" @checked($user->drive_announcements ?? true)>
                    </div>
                @endif
                <button type="submit" class="fda-btn mt-2" style="padding:.4rem .8rem;">Save</button>
            </form>
        </div>

        <!-- Appearance -->
        <div class="fda-panel mb-3" style="height:auto;">
            <h2><i class="ph ph-person-arms-spread"></i> Appearance</h2>
            <p class="hint">Make BloodLink easier to read and use. Changes show here straight away and are saved to your account, so they follow you to any device.</p>

            <form method="POST" action="{{ route('profile.appearance.update') }}" id="appearanceForm">
                @csrf
                @method('PATCH')

                <div class="row g-3">
                    <div class="col-lg-6">
                        <fieldset class="ap-group">
                            <legend>Text size</legend>
                            <div class="ap-choices">
                                @foreach (\App\Support\Appearance::TEXT_SIZES as $value => $label)
                                    <label class="ap-choice">
                                        <input type="radio" name="text_size" value="{{ $value }}" @checked(old('text_size', $user->text_size ?? 'normal') === $value)>
                                        <span class="face">
                                            <span class="ap-aa" style="font-size: {{ ['normal' => '1rem', 'large' => '1.15rem', 'larger' => '1.3rem'][$value] }};" aria-hidden="true">Aa</span>
                                            {{ $label }}
                                            <i class="ph-fill ph-check-circle tick" aria-hidden="true"></i>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <fieldset class="ap-group mb-0">
                            <legend>Sidebar colour</legend>
                            <div class="ap-choices">
                                @foreach (\App\Support\Appearance::SIDEBAR_THEMES as $value => [$label, $swatch])
                                    <label class="ap-choice">
                                        <input type="radio" name="sidebar_theme" value="{{ $value }}" data-swatch="{{ $swatch }}" @checked(old('sidebar_theme', $user->sidebar_theme ?? 'dark_crimson') === $value)>
                                        <span class="face">
                                            <span class="ap-swatch" style="background: {{ $swatch }};" aria-hidden="true"></span>
                                            {{ $label }}
                                            <i class="ph-fill ph-check-circle tick" aria-hidden="true"></i>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    </div>

                    <div class="col-lg-6">
                        <div class="ap-toggle form-switch" style="border-top:0; padding-top:0;">
                            <label for="apMotion">
                                <span class="t d-block">Reduce motion</span>
                                <span class="d d-block">Turns off animations and sliding effects. Already on if your device asks for less motion.</span>
                            </label>
                            <input type="hidden" name="reduce_motion" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="apMotion" name="reduce_motion" value="1" @checked(old('reduce_motion', $user->reduce_motion))>
                        </div>
                        <div class="ap-toggle form-switch">
                            <label for="apContrast">
                                <span class="t d-block">High contrast</span>
                                <span class="d d-block">Darker text, firmer borders, underlined links and a strong outline on whatever has focus.</span>
                            </label>
                            <input type="hidden" name="high_contrast" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="apContrast" name="high_contrast" value="1" @checked(old('high_contrast', $user->high_contrast))>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap pt-2" style="border-top: 1px solid var(--bl-border);">
                            <button type="submit" class="fda-btn mt-2"><i class="ph ph-check"></i> Save appearance</button>
                            <span class="hint mb-0 mt-2" id="apUnsaved" hidden>Previewing. Save to keep these changes.</span>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        @include('profile.partials.install-app')

        @if (auth()->user()->isMember())
            @include('profile.partials.saved-pages')
        @endif

        <!-- Delete account -->
        @php $keptBy = auth()->user()->organizationThatKeepsThisAccount(); @endphp
        <div class="fda-danger">
            @if ($keptBy)
                <h2><i class="ph-fill ph-warning"></i> Delete account</h2>
                <p class="mb-0">This account cannot be deleted, because {{ $keptBy->org_name }} has records (stock, drives, requests or staff) that must be kept to trace each bag of blood. Ask an administrator to suspend the organization instead.</p>
            @else
            <form method="POST" action="{{ route('profile.destroy') }}" class="row g-2 align-items-center" data-confirm="Delete your account permanently? This cannot be undone.">
                @csrf
                @method('DELETE')

                <div class="col-lg-6">
                    <h2><i class="ph-fill ph-warning"></i> Delete account</h2>
                    <p>Removes your account for good, with your donor card or organization if you have one. Your open blood requests are cancelled and the blood bank is told. Past requests and donations are kept without your name on them.</p>
                </div>
                <div class="col-sm-7 col-lg-4">
                    <input name="password" type="password" class="form-control @error('password', 'userDeletion') is-invalid @enderror" placeholder="Your password, to confirm" aria-label="Your password, to confirm" autocomplete="current-password">
                    @error('password', 'userDeletion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-sm-5 col-lg-2 d-grid">
                    <button type="submit" class="btn btn-outline-danger fw-bold"><i class="ph ph-trash"></i> Delete</button>
                </div>
            </form>
            @endif
        </div>

    </div>
    @push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        // Preview each choice on this page as soon as it is picked; saving keeps it.
        (function () {
            const form = document.getElementById('appearanceForm');
            if (!form) return;
            const root = document.documentElement;
            const note = document.getElementById('apUnsaved');

            const apply = () => {
                root.dataset.textSize = form.querySelector('input[name="text_size"]:checked')?.value || 'normal';
                const sidebar = form.querySelector('input[name="sidebar_theme"]:checked');
                root.dataset.sidebar = sidebar?.value || 'dark_crimson';
                // The phone's status bar follows the sidebar colour too (partials.pwa-head).
                const themeColor = document.querySelector('meta[name="theme-color"]');
                if (themeColor && sidebar?.dataset.swatch) themeColor.content = sidebar.dataset.swatch;
                root.dataset.motion = document.getElementById('apMotion').checked ? 'reduce' : 'full';
                root.dataset.contrast = document.getElementById('apContrast').checked ? 'high' : 'normal';
                note.hidden = false;
            };

            form.addEventListener('change', apply);
        })();
    </script>
    @endpush

</x-dynamic-component>
