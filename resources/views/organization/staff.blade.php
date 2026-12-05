<x-layouts.organization heading="Staff" subheading="Everyone who signs in for your organization">

    <div class="ob">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">{{ $org->org_name }}</div>
                <h1>Staff</h1>
                <p class="ob-head-sub">Each person signs in with their own email and password, so the activity log shows who did what. Nobody shares a password.</p>
            </div>
            <a href="{{ route('organization.audit.index') }}" class="ob-btn"><i class="ph ph-notebook"></i> Activity log</a>
        </div>

        @include('organization.partials.ui')

        <div class="row g-3">
            <div class="{{ $canManage ? 'col-lg-7' : 'col-12' }}">
                <div class="ob-panel">
                    <div class="ob-panel-head">
                        <p class="ob-panel-title"><i class="ph ph-users"></i> People</p>
                        <span class="ob-muted">{{ 1 + $staff->whereNull('removed_at')->count() }} with access</span>
                    </div>

                    @if ($owner)
                        <div class="ob-item">
                            <x-avatar :user="$owner" class="ob-avatar" style="width:36px;height:36px;border-radius:50%;font-size:.9rem;" />
                            <div class="me-auto" style="min-width:0;">
                                <div class="fw-semibold">{{ $owner->name }} @if ($owner->id === auth()->id())<span class="ob-muted">(you)</span>@endif</div>
                                <div class="ob-muted text-truncate">{{ $owner->email }}</div>
                            </div>
                            <span class="ob-badge ob-badge-blue">Owner</span>
                        </div>
                    @endif

                    @foreach ($staff as $member)
                        @php $active = $member->isActive(); $you = $member->user_id === auth()->id(); @endphp
                        <div class="ob-item" data-staff="{{ $member->id }}" style="{{ $active ? '' : 'opacity:.7;' }}">
                            <x-avatar :user="$member->user" class="ob-avatar" style="width:36px;height:36px;border-radius:50%;font-size:.9rem;" />
                            <div class="me-auto" style="min-width:0;">
                                <div class="fw-semibold">{{ $member->user->name }} @if ($you)<span class="ob-muted">(you)</span>@endif</div>
                                <div class="ob-muted text-truncate">{{ $member->user->email }}</div>
                                <div class="ob-muted" style="font-size:.78rem;">
                                    @if ($active)
                                        Added {{ $member->created_at->toDisplay()->format('M j, Y') }}{{ $member->addedBy ? ' by '.$member->addedBy->name : '' }}
                                        {{-- Choosing a password from the invitation (or "Forgot password") confirms the email,
                                             so an unconfirmed address means they have not signed in yet. --}}
                                        @unless ($member->user->hasVerifiedEmail())
                                            <span class="ob-badge ob-badge-amber ms-1">Invited, has not chosen a password yet</span>
                                        @endunless
                                    @else
                                        Removed {{ $member->removed_at->toDisplay()->format('M j, Y') }}. Cannot sign in.
                                    @endif
                                </div>
                            </div>

                            @if ($canManage && ! $you)
                                <div class="d-flex gap-2 flex-wrap justify-content-end">
                                    @if ($active)
                                        <form method="POST" action="{{ route('organization.staff.update', $member) }}" class="d-flex gap-1">
                                            @csrf
                                            @method('PATCH')
                                            <label class="visually-hidden" for="role{{ $member->id }}">Role for {{ $member->user->name }}</label>
                                            <select name="role" id="role{{ $member->id }}" class="ob-input form-select form-select-sm" style="width:auto;" data-autosubmit>
                                                @foreach ($roles as $value => $label)
                                                    <option value="{{ $value }}" @selected($member->role === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                        <form method="POST" action="{{ route('organization.staff.resend', $member) }}">
                                            @csrf
                                            <button type="submit" class="ob-btn ob-btn-sm" title="Email a new set-your-password link">Resend link</button>
                                        </form>
                                        <form method="POST" action="{{ route('organization.staff.destroy', $member) }}" data-confirm="Remove {{ $member->user->name }}? They are signed out now and cannot sign in again until restored.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="ob-btn ob-btn-sm" style="color:var(--bl-crimson);">Remove</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('organization.staff.restore', $member) }}">
                                            @csrf
                                            <button type="submit" class="ob-btn ob-btn-sm">Restore access</button>
                                        </form>
                                    @endif
                                </div>
                            @else
                                <span class="ob-badge {{ $active ? ($member->role === 'manager' ? 'ob-badge-blue' : 'ob-badge-grey') : 'ob-badge-amber' }}">{{ $active ? $roles[$member->role] : 'Removed' }}</span>
                            @endif
                        </div>
                    @endforeach

                    @if ($staff->isEmpty())
                        <p class="ob-muted mt-2 mb-0">Only the owner signs in for now.{{ $canManage ? ' Add the people who work with blood requests, stock and drives.' : '' }}</p>
                    @endif
                </div>
            </div>

            @if ($canManage)
                <div class="col-lg-5">
                    <div class="ob-panel">
                        <div class="ob-panel-head"><p class="ob-panel-title"><i class="ph ph-user-plus"></i> Add someone</p></div>
                        <form method="POST" action="{{ route('organization.staff.store') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="ob-label" for="staffName">Name</label>
                                <input type="text" name="name" id="staffName" value="{{ old('name') }}" class="ob-input form-control" required maxlength="255" autocomplete="off">
                                @error('name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label class="ob-label" for="staffEmail">Work email</label>
                                <input type="email" name="email" id="staffEmail" value="{{ old('email') }}" class="ob-input form-control" required maxlength="255" autocomplete="off">
                                @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label class="ob-label" for="staffRole">Role</label>
                                <select name="role" id="staffRole" class="ob-input form-select">
                                    @foreach ($roles as $value => $label)
                                        <option value="{{ $value }}" @selected(old('role', 'staff') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <div class="ob-hint">Staff handle requests, stock and drives. Managers can also add and remove staff and edit the organization's details.</div>
                            </div>
                            <button type="submit" class="ob-btn ob-btn-primary w-100"><i class="ph ph-paper-plane-tilt"></i> Add and email a link</button>
                            <p class="ob-hint mb-0 mt-2">They get an email with a link to choose their own password.</p>
                        </form>
                    </div>
                </div>
            @endif
        </div>

    </div>

    @push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        (function () {
            // A role change applies as soon as it is picked; removing someone asks first (data-confirm, app.js).
            document.querySelectorAll('select[data-autosubmit]').forEach((select) => {
                select.addEventListener('change', () => select.form.submit());
            });
        })();
    </script>
    @endpush

</x-layouts.organization>
