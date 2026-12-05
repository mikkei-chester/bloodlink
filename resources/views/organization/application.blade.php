<x-guest-layout>

    @php
        $status = $organization->verification_status;
        $isOwner = $organization->user_id === auth()->id();
        $isAdmin = auth()->user()->role === 'admin';
        $typeLabels = ['hospital' => 'Hospital', 'blood_bank' => 'Blood bank', 'ngo' => 'NGO / charity', 'other' => 'Other'];

        $headline = [
            'pending' => ['Your application is being reviewed', 'An administrator is checking your details and verification document. You do not need to do anything right now.'],
            'approved' => ['Your organization is verified', 'You can now use the organization portal.'],
            'rejected' => ['Your application was not approved', 'You can fix the problem below and send it for review again.'],
            'suspended' => ['Your organization is suspended', 'An administrator closed the portal for now. Nothing has been deleted, and it opens again if the administrator reinstates it.'],
        ][$status];

        // Three steps; the middle one carries the outcome.
        $steps = [
            ['Application submitted', $organization->created_at->toDisplay()->format('M j, Y · g:i A'), 'done'],
            [
                $status === 'rejected' ? 'Not approved' : 'Review by an administrator',
                $status === 'pending' ? 'In progress' : ($organization->verified_at ? $organization->verified_at->toDisplay()->format('M j, Y · g:i A') : 'Completed'),
                $status === 'pending' ? 'current' : ($status === 'rejected' ? 'failed' : 'done'),
            ],
            [
                'Portal access',
                $status === 'approved' ? 'Open' : ($status === 'suspended' ? 'Closed while suspended' : 'Opens once approved'),
                $status === 'approved' ? 'done' : ($status === 'suspended' ? 'failed' : 'todo'),
            ],
        ];
    @endphp

    <style>
        body { background: #FAF3F1; color: var(--bl-text); }
        .oa-bar { background: #fff; border-bottom: 1px solid var(--bl-border); padding: .55rem 1.25rem; display: flex; align-items: center; gap: .75rem; flex-wrap: wrap; }
        .oa-brand { display: flex; align-items: center; gap: .6rem; font-weight: 800; letter-spacing: .03em; color: var(--bl-text); text-decoration: none; }
        .oa-wrap { max-width: 82rem; margin: 0 auto; padding: 1.1rem 1.25rem 1.25rem; }
        .oa-eyebrow { font-size: .7rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--bl-muted); }
        .oa-wrap h1 { font-weight: 800; font-size: 1.45rem; letter-spacing: -0.01em; margin: .1rem 0 .2rem; }
        .oa-lead { color: var(--bl-text-2); font-size: .9rem; }
        .oa-panel { background: #fff; border: 1px solid var(--bl-border); border-radius: 14px; padding: 1rem 1.15rem; height: 100%; }
        .oa-title { font-weight: 700; font-size: .98rem; margin: 0 0 .8rem; display: flex; align-items: center; gap: .45rem; }
        .oa-title i { color: #A6322F; }
        .oa-muted { color: var(--bl-muted); font-size: .84rem; }

        .oa-badge { font-size: .76rem; font-weight: 700; padding: .25rem .7rem; border-radius: 999px; display: inline-flex; align-items: center; gap: .35rem; }
        .oa-badge.pending { background: #FCF3D9; color: #7A5200; }
        .oa-badge.approved { background: #DCEEE0; color: #1F5C36; }
        .oa-badge.rejected { background: #FBE3E1; color: #7A231D; }
        .oa-badge.suspended { background: #FCF3D9; color: #7A5200; }

        .oa-steps { list-style: none; margin: 0; padding: 0; }
        .oa-steps li { display: flex; gap: .8rem; padding-bottom: .85rem; position: relative; }
        .oa-steps li:last-child { padding-bottom: 0; }
        .oa-steps li:not(:last-child)::before { content: ''; position: absolute; left: 13px; top: 28px; bottom: 0; width: 2px; background: var(--bl-border); }
        .oa-steps li.done:not(:last-child)::before { background: #BFE0C8; }
        .oa-dot { width: 28px; height: 28px; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-size: .8rem; font-weight: 800; background: #F1EDE9; color: var(--bl-muted); z-index: 1; }
        .oa-steps li.done .oa-dot { background: #DCEEE0; color: #1F5C36; }
        .oa-steps li.current .oa-dot { background: #7A231D; color: #fff; }
        .oa-steps li.failed .oa-dot { background: #FBE3E1; color: #7A231D; }
        .oa-step-name { font-weight: 700; font-size: .92rem; }
        .oa-steps li.todo .oa-step-name { color: var(--bl-muted); }

        .oa-kv { display: flex; justify-content: space-between; gap: 1rem; padding: .36rem 0; border-bottom: 1px solid #F5F2EF; font-size: .88rem; }
        .oa-kv:last-child { border-bottom: 0; }
        .oa-kv .k { color: var(--bl-muted); }
        .oa-kv .v { font-weight: 600; text-align: right; overflow-wrap: anywhere; }

        .oa-btn { border: 1px solid var(--bl-border-strong); background: #fff; color: var(--bl-text-2); border-radius: 10px; padding: .5rem .95rem; font-size: .84rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: .4rem; white-space: nowrap; }
        .oa-btn:hover { background: #F7F4F1; color: var(--bl-text); }
        .oa-btn-primary { background: #7A231D; border-color: #7A231D; color: #fff; }
        .oa-btn-primary:hover { background: #611B16; border-color: #611B16; color: #fff; }

        .oa-alert { border-radius: 10px; padding: .65rem .95rem; font-size: .88rem; font-weight: 600; margin-bottom: 1rem; display: flex; gap: .5rem; }
        .oa-alert.ok { background: #DCEEE0; color: #1F5C36; }
        .oa-alert.bad { background: #FBE3E1; color: #7A231D; }
        .oa-reason { background: #FFF8F7; border: 1px solid #F3C9C5; border-radius: 12px; padding: .85rem 1rem; margin-bottom: 1rem; }
        .oa-list { list-style: none; margin: 0; padding: 0; }
        .oa-list li { display: flex; gap: .55rem; font-size: .86rem; color: var(--bl-text-2); padding: .3rem 0; }
        .oa-list i { color: #7A231D; width: 1.1rem; text-align: center; flex-shrink: 0; margin-top: .1rem; }
    </style>

    <header class="oa-bar">
        <a href="{{ url('/') }}" class="oa-brand me-auto">
            <x-brand-mark size="32" style="color:#7A231D;" /> BLOODLINK
        </a>
        @if (! $isAdmin)
            <span class="oa-muted">Signed in as {{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="oa-btn"><i class="ph ph-sign-out"></i> Log out</button>
            </form>
        @else
            <a href="{{ route('admin.organizations.index') }}" class="oa-btn"><i class="ph ph-caret-left"></i> Back to organizations</a>
        @endif
    </header>

    <main class="oa-wrap">

        @include('partials.verify-email-banner')
        @if (session('portal_notice'))
            <div class="oa-alert ok" role="status"><i class="ph-fill ph-info"></i> <span>{{ session('portal_notice') }}</span></div>
        @endif
        @if (session('success'))
            <div class="oa-alert ok"><i class="ph-fill ph-check-circle"></i> <span>{{ session('success') }}</span></div>
        @endif
        @if (session('error'))
            <div class="oa-alert bad"><i class="ph-fill ph-warning"></i> <span>{{ session('error') }}</span></div>
        @endif
        @if ($errors->any())
            <div class="oa-alert bad">
                <i class="ph-fill ph-warning"></i>
                <div>@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
            </div>
        @endif

        <div class="d-flex align-items-start gap-3 flex-wrap mb-3">
            <div class="me-auto">
                <div class="oa-eyebrow">Organization application &middot; {{ $organization->org_name }}</div>
                <h1>{{ $headline[0] }}</h1>
                <p class="oa-lead mb-0">{{ $headline[1] }}</p>
            </div>
            <span class="oa-badge {{ $status }}">
                <i class="{{ $status === 'suspended' ? 'ph-fill ph-pause-circle' : \App\Support\Icons::classes(['pending' => 'bi-hourglass-split', 'approved' => 'bi-patch-check-fill', 'rejected' => 'bi-x-circle-fill'][$status]) }}"></i>
                {{ ['pending' => 'Pending review', 'approved' => 'Verified', 'rejected' => 'Not approved', 'suspended' => 'Suspended'][$status] }}
            </span>
        </div>

        <div class="row g-3">
            <div class="col-lg-4">

                <!-- Where the application stands -->
                <div class="oa-panel">
                    <p class="oa-title"><i class="ph ph-signpost"></i> Where your application stands</p>
                    <ol class="oa-steps">
                        @foreach ($steps as $n => [$name, $detail, $state])
                            <li class="{{ $state }}">
                                <span class="oa-dot">
                                    @if ($state === 'done') <i class="ph ph-check"></i>
                                    @elseif ($state === 'failed') <i class="ph ph-x"></i>
                                    @else {{ $n + 1 }}
                                    @endif
                                </span>
                                <div>
                                    <div class="oa-step-name">{{ $name }}</div>
                                    <div class="oa-muted">{{ $detail }}</div>
                                </div>
                            </li>
                        @endforeach
                    </ol>

                    @if ($status === 'approved' && $isOwner)
                        <a href="{{ route('organization.dashboard') }}" class="oa-btn oa-btn-primary mt-3"><i class="ph ph-squares-four"></i> Go to your dashboard</a>
                    @elseif ($status === 'pending' && $isOwner)
                        <a href="{{ route('organizations.show', $organization) }}" class="oa-btn mt-3"><i class="ph ph-arrow-clockwise"></i> Check again</a>
                        <p class="oa-muted mt-2 mb-0">We will email you when it is reviewed. You can also sign in on the Organization tab at any time to see the result here.</p>
                    @endif
                </div>
            </div>

            <div class="col-lg-4">
                @if ($status === 'rejected')
                    <!-- Why, and how to try again -->
                    <div class="oa-panel">
                        <p class="oa-title"><i class="ph ph-arrows-clockwise"></i> Fix it and resubmit</p>

                        <div class="oa-reason">
                            <div class="oa-eyebrow mb-1">Reason given by the administrator</div>
                            <div style="font-size:.92rem;">{{ $organization->rejection_note ?: 'No reason was recorded. The most common cause is a verification document that is unclear, expired or does not match the organization name.' }}</div>
                        </div>

                        @if ($isOwner)
                            <form method="POST" action="{{ route('organizations.resubmit', $organization) }}" enctype="multipart/form-data">
                                @csrf
                                <label class="form-label small fw-semibold" for="oaDocument">New verification document</label>
                                <input type="file" class="form-control" id="oaDocument" name="verification_document" accept=".pdf,.jpg,.jpeg,.png" required>
                                <div class="oa-muted mt-1 mb-3">A license, permit or accreditation that shows the organization's name. PDF, JPG or PNG, up to 5 MB.</div>
                                <button type="submit" class="oa-btn oa-btn-primary"><i class="ph ph-paper-plane-tilt"></i> Send for review again</button>
                            </form>
                        @endif
                    </div>
                @elseif ($status === 'pending')
                    <!-- What happens next -->
                    <div class="oa-panel">
                        <p class="oa-title"><i class="ph ph-info"></i> While you wait</p>
                        <ul class="oa-list">
                            <li><i class="ph ph-shield-check"></i> <span>An administrator opens your document and checks it against the details you gave.</span></li>
                            <li><i class="ph ph-lock"></i> <span>The portal stays closed until then, so that only verified organizations handle blood requests and stock.</span></li>
                            <li><i class="ph ph-lock-open"></i> <span>Once approved you can receive blood requests, keep your stock, and post donation drives.</span></li>
                            <li><i class="ph ph-arrows-clockwise"></i> <span>If it is not approved you will see the reason here and can send a new document.</span></li>
                        </ul>
                    </div>
                @elseif ($status === 'suspended')
                    <!-- Why the portal is closed -->
                    <div class="oa-panel">
                        <p class="oa-title"><i class="ph ph-pause-circle"></i> Why it was suspended</p>

                        <div class="oa-reason">
                            <div class="oa-eyebrow mb-1">Reason given by the administrator</div>
                            <div style="font-size:.92rem;">{{ $organization->suspension_reason ?: 'No reason was recorded.' }}</div>
                            @if ($organization->suspended_at)
                                <div class="oa-muted mt-2">Since {{ $organization->suspended_at->toDisplay()->format('M j, Y · g:i A') }}</div>
                            @endif
                        </div>

                        <ul class="oa-list">
                            <li><i class="ph ph-lock"></i> <span>The portal is closed for the owner and every staff member.</span></li>
                            <li><i class="ph ph-eye-slash"></i> <span>The organization does not appear to donors or to people requesting blood.</span></li>
                            <li><i class="ph ph-shield-check"></i> <span>Your stock records, requests and drives are all kept as they were.</span></li>
                            <li><i class="ph ph-chat-circle-text"></i> <span>If you think this is a mistake, contact a BloodLink administrator. They can reinstate the organization.</span></li>
                        </ul>
                    </div>
                @else
                    <div class="oa-panel">
                        <p class="oa-title"><i class="ph ph-rocket-launch"></i> What you can do now</p>
                        <ul class="oa-list">
                            <li><i class="ph ph-clipboard-text"></i> <span>Review blood requests sent to you, confirm their priority and dispatch units.</span></li>
                            <li><i class="ph ph-drop-half"></i> <span>Record blood coming in and going out; the stock count keeps itself.</span></li>
                            <li><i class="ph ph-megaphone"></i> <span>Post donation drives and log the donations on the day.</span></li>
                        </ul>
                    </div>
                @endif
            </div>

            <!-- What was submitted -->
            <div class="col-lg-4">
                <div class="oa-panel">
                    <p class="oa-title"><i class="ph ph-buildings"></i> What you submitted</p>
                    <div class="oa-kv"><span class="k">Organization</span><span class="v">{{ $organization->org_name }}</span></div>
                    <div class="oa-kv"><span class="k">Type</span><span class="v">{{ $typeLabels[$organization->org_type] ?? ucfirst($organization->org_type) }}</span></div>
                    <div class="oa-kv"><span class="k">City</span><span class="v">{{ $organization->city ?: 'Not given' }}</span></div>
                    <div class="oa-kv"><span class="k">Contact number</span><span class="v">{{ $organization->phone ?: 'Not given' }}</span></div>
                    <div class="oa-kv"><span class="k">Representative</span><span class="v">{{ $organization->representative }}@if ($organization->position), {{ $organization->position }}@endif</span></div>
                    <div class="oa-kv"><span class="k">Stores blood</span><span class="v">{{ $organization->has_blood_storage ? 'Yes' . ($organization->facility_name ? ', ' . $organization->facility_name : '') : 'No' }}</span></div>
                    <div class="oa-kv"><span class="k">Map location</span><span class="v">{{ $organization->latitude !== null ? 'Pinned' : 'Not pinned' }}</span></div>
                    <div class="oa-kv"><span class="k">Verification document</span><span class="v">{{ $organization->document_path ? 'Uploaded' : 'Missing' }}</span></div>
                    <p class="oa-muted mt-2 mb-0">Editable in Organization Settings {{ $status === 'suspended' ? 'once the portal is open again' : 'once approved' }}.</p>
                </div>
            </div>
        </div>
    </main>
</x-guest-layout>
