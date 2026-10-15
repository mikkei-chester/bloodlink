<x-landingPage.adminSidebar heading="User Detail" :subheading="$user->name">

    @php
        $type = $user->accountType();
        $typeBadge = [
            'admin' => ['Administrator', 'ob-badge-red', 'bi-shield-fill'],
            'organization' => ['Organization account', 'ob-badge-blue', 'bi-building'],
            'member' => ['Member', 'ob-badge-grey', 'bi-person'],
        ][$type];

        $verifyBadge = [
            'approved' => ['Verified', 'ob-badge-green'],
            'pending' => ['Pending review', 'ob-badge-amber'],
            'rejected' => ['Rejected', 'ob-badge-red'],
        ];

        $isSelf = $user->id === auth()->id();
    @endphp

    <style>
        .us-hero { display: flex; align-items: center; gap: 1.1rem; flex-wrap: wrap; background: #fff; border: 1px solid var(--bl-border); border-radius: 14px; padding: 1.25rem 1.4rem; margin-bottom: 1rem; }
        .us-avatar { width: 64px; height: 64px; border-radius: 50%; flex-shrink: 0; background: #7A231D; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.6rem; font-weight: 800; }
        .us-hero h1 { font-weight: 800; font-size: 1.5rem; margin: 0; letter-spacing: -0.01em; }
        .us-facts { display: flex; gap: 1.75rem; flex-wrap: wrap; margin-left: auto; }
        .us-fact { text-align: right; line-height: 1.15; }
        .us-fact .n { font-size: 1.35rem; font-weight: 700; font-variant-numeric: tabular-nums; }
        .us-fact .l { font-size: .68rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--bl-muted); }

        .us-row { display: flex; justify-content: space-between; gap: 1rem; padding: .55rem 0; border-bottom: 1px solid #F5F2EF; font-size: .88rem; }
        .us-row:last-child { border-bottom: 0; }
        .us-row .k { color: var(--bl-muted); }
        .us-row .v { font-weight: 600; text-align: right; overflow-wrap: anywhere; }

        .us-danger { background: #FFF8F7; border: 1px solid #F3C9C5; border-radius: 14px; padding: 1rem 1.25rem; }
        .us-danger-btn { border: 1px solid #A6322F; background: #fff; color: #A6322F; border-radius: 10px; padding: .5rem .95rem; font-size: .84rem; font-weight: 700; white-space: nowrap; }
        .us-danger-btn:hover { background: #A6322F; color: #fff; }
    </style>

    <div class="ob" style="max-width: 72rem; margin: 0 auto;">

        <a href="{{ route('admin.users.index') }}" class="ob-back"><i class="bi bi-chevron-left"></i> Back to users</a>

        @include('admin.partials.ui')

        <!-- Who this is -->
        <div class="us-hero">
            <x-avatar :user="$user" class="us-avatar" />
            <div style="min-width:0;">
                <h1>{{ $user->name }}</h1>
                <div class="ob-muted" style="font-size:.88rem;">{{ $user->email }}</div>
                <div class="mt-2 d-flex gap-2 flex-wrap">
                    <span class="ob-badge {{ $typeBadge[1] }}"><i class="bi {{ $typeBadge[2] }}"></i> {{ $typeBadge[0] }}</span>
                    @if ($user->donorProfile)
                        <span class="ob-badge ob-badge-red"><i class="bi bi-droplet-fill"></i> Donor, {{ $user->donorProfile->blood_type }}</span>
                    @endif
                    @if ($isSelf)
                        <span class="ob-badge ob-badge-amber">This is you</span>
                    @endif
                </div>
            </div>
            <div class="us-facts">
                <div class="us-fact"><div class="n">{{ number_format($user->blood_requests_count) }}</div><div class="l">Requests posted</div></div>
                <div class="us-fact"><div class="n">{{ number_format($user->donations_count + $driveDonations) }}</div><div class="l">Donations</div></div>
                <div class="us-fact"><div class="n">{{ $user->created_at->toDisplay()->format('M Y') }}</div><div class="l">Joined</div></div>
            </div>
        </div>

        <div class="row g-3">
            <!-- Account -->
            <div class="col-lg-7">
                <div class="ob-panel mb-3">
                    <p class="ob-panel-title mb-2"><i class="bi bi-person-lines-fill"></i> Account</p>
                    <div class="us-row"><span class="k">Full name</span><span class="v">{{ $user->name }}</span></div>
                    <div class="us-row"><span class="k">Email</span><span class="v">{{ $user->email }}</span></div>
                    <div class="us-row"><span class="k">Phone</span><span class="v">{{ $user->phone ?: 'Not given' }}</span></div>
                    <div class="us-row"><span class="k">City</span><span class="v">{{ $user->city ?: 'Not given' }}</span></div>
                    <div class="us-row"><span class="k">Joined</span><span class="v">{{ $user->created_at->toDisplay()->format('F j, Y') }}</span></div>
                </div>

                @if ($user->donorProfile)
                    @php [$label, $class] = $verifyBadge[$user->donorProfile->verification_status] ?? ['Pending review', 'ob-badge-amber']; @endphp
                    <div class="ob-panel mb-3">
                        <div class="ob-panel-head mb-2">
                            <p class="ob-panel-title"><i class="bi bi-droplet-half"></i> Donor card</p>
                            <span class="ob-badge {{ $class }}">{{ $label }}</span>
                        </div>
                        <div class="us-row"><span class="k">Blood type</span><span class="v"><span class="ob-bt">{{ $user->donorProfile->blood_type }}</span></span></div>
                        <div class="us-row"><span class="k">Last donation</span><span class="v">{{ $user->donorProfile->last_donation_date ? \Carbon\Carbon::parse($user->donorProfile->last_donation_date)->format('F j, Y') : 'None on record' }}</span></div>
                        <div class="us-row">
                            <span class="k">Card file</span>
                            <span class="v">
                                @if ($user->donorProfile->id_document_path)
                                    <a href="{{ route('admin.donors.document', $user->donorProfile) }}" target="_blank" rel="noopener" class="ad-doc"><i class="bi bi-file-earmark-text"></i> Open</a>
                                @else
                                    None uploaded
                                @endif
                            </span>
                        </div>
                    </div>
                @endif

                @if ($user->organization)
                    @php [$label, $class] = $verifyBadge[$user->organization->verification_status] ?? ['Pending review', 'ob-badge-amber']; @endphp
                    <div class="ob-panel">
                        <div class="ob-panel-head mb-2">
                            <p class="ob-panel-title"><i class="bi bi-building"></i> Organization</p>
                            <span class="ob-badge {{ $class }}">{{ $label }}</span>
                        </div>
                        <div class="us-row"><span class="k">Name</span><span class="v">{{ $user->organization->org_name }}</span></div>
                        <div class="us-row"><span class="k">Type</span><span class="v">{{ ucfirst(str_replace('_', ' ', $user->organization->org_type)) }}</span></div>
                        <div class="us-row"><span class="k">City</span><span class="v">{{ $user->organization->city ?: 'Not given' }}</span></div>
                        <div class="us-row"><span class="k">Representative</span><span class="v">{{ $user->organization->representative ?: 'Not given' }}</span></div>
                    </div>
                @endif
            </div>

            <!-- Actions -->
            <div class="col-lg-5">
                <div class="ob-panel mb-3">
                    <p class="ob-panel-title mb-1"><i class="bi bi-person-gear"></i> Administrator access</p>
                    @if ($type === 'admin')
                        <p class="ob-muted mb-3">This account is an administrator: it can verify organizations and donor cards and manage accounts.</p>
                        @unless ($isSelf)
                            <form method="POST" action="{{ route('admin.users.role', $user) }}" onsubmit="return confirm('Remove administrator access from {{ addslashes($user->name) }}?');">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="role" value="requester">
                                <button type="submit" class="ob-btn"><i class="bi bi-shield-x"></i> Remove administrator access</button>
                            </form>
                        @endunless
                    @elseif ($type === 'organization')
                        <p class="ob-muted mb-0">This is an organization account. It works only in the organization portal and cannot donate, request blood or be an administrator.</p>
                    @elseif ($user->donorProfile)
                        <p class="ob-muted mb-0">This member holds a donor card, so it cannot be made an administrator. Administrators use a separate account.</p>
                    @else
                        <p class="ob-muted mb-3">Administrators can verify organizations and donor cards and manage accounts. An administrator cannot donate or request blood with the same account.</p>
                        <form method="POST" action="{{ route('admin.users.role', $user) }}" onsubmit="return confirm('Make {{ addslashes($user->name) }} an administrator?');">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="role" value="admin">
                            <button type="submit" class="ob-btn ob-btn-primary"><i class="bi bi-shield-check"></i> Make administrator</button>
                        </form>
                    @endif
                </div>

                @unless ($isSelf)
                    <div class="us-danger">
                        <p class="ob-panel-title mb-1" style="color:#A6322F;"><i class="bi bi-exclamation-triangle-fill"></i> Delete account</p>
                        <p class="ob-muted mb-3">Removes the account{{ $user->donorProfile ? ' and its donor card' : '' }}{{ $user->organization ? ' and its organization' : '' }} for good. Requests and donations are kept without the name.</p>
                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Delete {{ addslashes($user->name) }} permanently? This cannot be undone.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="us-danger-btn"><i class="bi bi-trash3"></i> Delete this account</button>
                        </form>
                    </div>
                @endunless
            </div>
        </div>

    </div>

</x-landingPage.adminSidebar>
