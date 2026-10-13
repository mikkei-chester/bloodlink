<x-landingPage.adminSidebar heading="Donor Verification" subheading="Review submitted blood donor cards">

    <style>
        .fddd { color: #1C1C1E; }

        /* Banner */
        .fddd-banner { position: relative; overflow: hidden; background: #7A231D; border-radius: 20px; padding: 2.1rem 2.25rem; margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between; gap: 1.5rem; flex-wrap: wrap; }
        .fddd-banner::after { content: ''; position: absolute; right: -60px; top: -60px; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.06); }
        .fddd-banner .eyebrow { color: #F0B8AE; font-weight: 700; font-size: .82rem; letter-spacing: .04em; display: flex; align-items: center; gap: .4rem; }
        .fddd-banner h1 { color: #fff; font-weight: 800; font-size: 1.9rem; margin: .3rem 0 .6rem; letter-spacing: -0.01em; }
        .fddd-banner p { color: rgba(255,255,255,.82); max-width: 36rem; margin: 0; }
        .fddd-banner .count { background: rgba(255,255,255,.15); color: #fff; border-radius: 999px; padding: .3rem .9rem; font-size: .78rem; font-weight: 700; display: inline-flex; align-items: center; gap: .4rem; white-space: nowrap; }

        /* Success alert */
        .fddd-alert { background: #DFF3E6; color: #2F7B4C; border-radius: 12px; padding: .85rem 1.1rem; font-size: .88rem; font-weight: 600; margin-bottom: 1.25rem; display: flex; align-items: center; gap: .5rem; }

        /* Filter panel */
        .fddd-filter { background: #fff; border: 1px solid #EFEAE6; border-radius: 16px; padding: 1.25rem 1.35rem; margin-bottom: 1.5rem; }
        .fddd-filter .form-label { font-size: .78rem; font-weight: 700; color: #4A4744; margin-bottom: .35rem; }
        .fddd-filter .form-control, .fddd-filter .form-select { border: 1px solid #E4E1DC; border-radius: 10px; font-size: .88rem; padding: .6rem .85rem; }
        .fddd-filter .form-control:focus, .fddd-filter .form-select:focus { border-color: #7A231D; box-shadow: 0 0 0 3px rgba(122,35,29,.12); }
        .fddd-btn-filter { width: 100%; background: #7A231D; border: 0; color: #fff; border-radius: 10px; padding: .65rem 1rem; font-weight: 700; font-size: .88rem; display: inline-flex; align-items: center; justify-content: center; gap: .4rem; }
        .fddd-btn-filter:hover { background: #611B16; color: #fff; }

        /* Section header */
        .fddd-panel-title { font-weight: 700; font-size: .95rem; display: flex; align-items: center; gap: .4rem; margin-bottom: 0; }
        .fddd-panel-title i { color: #A6322F; }
        .fddd-badge { font-size: .72rem; font-weight: 700; padding: .3rem .65rem; border-radius: 999px; display: inline-flex; align-items: center; gap: .3rem; white-space: nowrap; }
        .fddd-badge-pending    { background: #FEF3D6; color: #92700F; }
        .fddd-badge-approved   { background: #DFF3E6; color: #2F7B4C; }
        .fddd-badge-rejected   { background: #FBE3E1; color: #A6322F; }
        .fddd-badge-unverified { background: #F1EDE9; color: #6B6862; }

        /* Donor rows */
        .fddd-item { background: #fff; border: 1px solid #EFEAE6; border-radius: 14px; padding: 1rem 1.15rem; display: flex; align-items: center; justify-content: space-between; gap: .9rem; margin-bottom: .75rem; transition: box-shadow .15s ease, transform .15s ease; }
        .fddd-item:hover { box-shadow: 0 8px 20px rgba(28,28,30,.06); transform: translateY(-1px); }
        .fddd-item .bt { min-width: 44px; height: 44px; border-radius: 10px; flex-shrink: 0; background: linear-gradient(135deg, #C85A54 0%, #A6322F 100%); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: .92rem; padding: 0 .5rem; }
        .fddd-item .body { flex: 1; min-width: 0; }
        .fddd-item .name { font-weight: 700; font-size: .9rem; }
        .fddd-item .meta { color: #6B6862; font-size: .78rem; margin-top: .15rem; }
        .fddd-item .meta a { color: #7A231D; font-weight: 600; text-decoration: none; }
        .fddd-item .meta a:hover { text-decoration: underline; }

        /* Action buttons */
        .fddd-actions { display: flex; align-items: center; gap: .5rem; flex-shrink: 0; }
        .fddd-btn-approve { background: #2F7B4C; border: 0; color: #fff; border-radius: 8px; font-size: .78rem; font-weight: 700; padding: .4rem .95rem; display: inline-flex; align-items: center; gap: .35rem; }
        .fddd-btn-approve:hover { background: #276A41; color: #fff; }
        .fddd-btn-reject { background: #fff; border: 1px solid #A6322F; color: #A6322F; border-radius: 8px; font-size: .78rem; font-weight: 700; padding: .4rem .95rem; display: inline-flex; align-items: center; gap: .35rem; }
        .fddd-btn-reject:hover { background: #A6322F; color: #fff; }

        /* Pagination */
        .fddd-pagination .page-link { color: #7A231D; border: 1px solid #EFEAE6; font-size: .85rem; font-weight: 600; padding: .45rem .8rem; }
        .fddd-pagination .page-item.active .page-link { background: #7A231D; border-color: #7A231D; color: #fff; }
        .fddd-pagination .page-item.disabled .page-link { color: #B8B3AC; background: #FAF8F6; }
        .fddd-pagination .page-link:focus { box-shadow: 0 0 0 3px rgba(122,35,29,.12); }

        @media (max-width: 575.98px) {
            .fddd-item { flex-wrap: wrap; }
            .fddd-actions { width: 100%; justify-content: flex-end; }
        }
    </style>

    <div class="fddd">

        <!-- Banner -->
        <div class="fddd-banner">
            <div>
                <div class="eyebrow"><i class="bi bi-person-heart"></i> DONOR VERIFICATION</div>
                <h1>Donor Verification</h1>
                <p>Review submitted blood donor cards and verify donor accounts.</p>
            </div>
            <span class="count"><i class="bi bi-hourglass-split"></i> {{ $pendingCount }} pending</span>
        </div>

        @if (session('success'))
            <div class="fddd-alert"><i class="bi bi-check-circle-fill"></i> {{ session('success') }}</div>
        @endif

        <!-- Filters -->
        <form method="GET" class="fddd-filter">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Search</label>
                    <input type="text" name="q" class="form-control" value="{{ request('q') }}" placeholder="Name or email...">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Blood Type</label>
                    <select name="blood_type" class="form-select">
                        <option value="">All</option>
                        @foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $type)
                            <option value="{{ $type }}" {{ request('blood_type') === $type ? 'selected' : '' }}>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="fddd-btn-filter"><i class="bi bi-funnel"></i> Filter</button>
                </div>
            </div>
        </form>

        <!-- Donor list -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <p class="fddd-panel-title"><i class="bi bi-people-fill"></i> Donors</p>
            <span class="fddd-badge fddd-badge-pending"><i class="bi bi-hourglass-split"></i> {{ $pendingCount }} pending</span>
        </div>

        @forelse ($donors as $donor)
            <div class="fddd-item">
                <div class="d-flex align-items-center gap-3" style="min-width:0;">
                    <div class="bt">{{ $donor->blood_type }}</div>
                    <div class="body">
                        <div class="name">{{ $donor->user->name }}</div>
                        <div class="meta">
                            {{ $donor->user->email }}
                            @if ($donor->id_document_path)
                                &middot; <a href="{{ route('admin.donors.document', $donor) }}" target="_blank"><i class="bi bi-paperclip"></i> view card</a>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="fddd-actions">
                    @if ($donor->verification_status === 'pending')
                        <form method="POST" action="{{ route('admin.donors.approve', $donor) }}">
                            @csrf
                            <button type="submit" class="fddd-btn-approve"><i class="bi bi-check-lg"></i> Approve</button>
                        </form>
                        <form method="POST" action="{{ route('admin.donors.reject', $donor) }}">
                            @csrf
                            <input type="text" name="note" class="form-control form-control-sm mb-1" maxlength="1000" placeholder="Reason for rejection (optional)" aria-label="Reason for rejection">
                            <button type="submit" class="fddd-btn-reject"><i class="bi bi-x-lg"></i> Reject</button>
                        </form>
                    @elseif ($donor->verification_status === 'approved')
                        <span class="fddd-badge fddd-badge-approved"><i class="bi bi-check-circle-fill"></i> Verified</span>
                    @elseif ($donor->verification_status === 'rejected')
                        <span class="fddd-badge fddd-badge-rejected"><i class="bi bi-x-circle-fill"></i> Rejected</span>
                    @else
                        <span class="fddd-badge fddd-badge-unverified"><i class="bi bi-question-circle-fill"></i> Unverified</span>
                    @endif
                </div>
            </div>
        @empty
            <div class="fddd-item"><p class="text-secondary small mb-0">No donors match your filters.</p></div>
        @endforelse

        <div class="mt-3 fddd-pagination">{{ $donors->links() }}</div>

    </div>

</x-landingPage.adminSidebar>