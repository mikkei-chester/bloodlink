<x-layouts.admin heading="Organizations" subheading="Verification queue and platform stats">

    @php
        $typeLabels = ['hospital' => 'Hospital', 'blood_bank' => 'Blood bank', 'ngo' => 'NGO', 'other' => 'Other'];
        $tabs = ['' => ['All', $stats['total']], 'pending' => ['Pending', $stats['pending']], 'approved' => ['Approved', $stats['approved']], 'rejected' => ['Rejected', $stats['rejected']], 'suspended' => ['Suspended', $stats['suspended']]];
    @endphp

    <div class="ob">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">Admin console</div>
                <h1>Organizations</h1>
                <p class="ob-head-sub">
                    @if ($stats['pending'] > 0)
                        {{ $stats['pending'] }} registration{{ $stats['pending'] === 1 ? '' : 's' }} waiting. Open the document, then approve or reject.
                    @else
                        No registrations are waiting for review.
                    @endif
                </p>
            </div>
            <a href="{{ route('admin.exports.organizations') }}" class="ob-btn"><i class="ph ph-file-csv"></i> Export CSV</a>
        </div>

        @include('admin.partials.ui')

        <!-- KPI tiles -->
        <div class="row g-3 mb-3">
            <div class="col-sm-6 col-xl-3">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#FCF3D9; color:#8C5D00;"><i class="ph ph-hourglass-medium"></i></span>
                    <div>
                        <div class="ob-kpi-label">Pending</div>
                        <div class="ob-kpi-value">{{ number_format($stats['pending']) }}</div>
                        <div class="ob-kpi-caption">Waiting for your review</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#DCEEE0; color:#2E7D42;"><i class="ph-fill ph-seal-check"></i></span>
                    <div>
                        <div class="ob-kpi-label">Approved</div>
                        <div class="ob-kpi-value">{{ number_format($stats['approved']) }}</div>
                        <div class="ob-kpi-caption">Can use the organization portal</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#FBE3E1; color:#A6322F;"><i class="ph-fill ph-x-circle"></i></span>
                    <div>
                        <div class="ob-kpi-label">Rejected</div>
                        <div class="ob-kpi-value">{{ number_format($stats['rejected']) }}</div>
                        <div class="ob-kpi-caption">Registration turned down</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="ob-kpi">
                    <span class="ob-kpi-icon" style="background:#DCE9F7; color:#2C6BA6;"><i class="ph ph-clipboard-text"></i></span>
                    <div>
                        <div class="ob-kpi-label">Requests awaiting priority</div>
                        <div class="ob-kpi-value">{{ number_format($stats['awaiting_priority']) }}</div>
                        <div class="ob-kpi-caption">Of {{ number_format($stats['total_requests']) }} requests sent to organizations</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="ob-panel">
            <div class="ad-tabs mb-3">
                @foreach ($tabs as $key => [$label, $count])
                    <a href="{{ route('admin.organizations.index', $key ? ['status' => $key] : []) }}" class="ad-tab {{ ($status ?? '') === $key ? 'active' : '' }}" @if (($status ?? '') === $key) aria-current="true" @endif>
                        {{ $label }} <span class="cnt">{{ $count }}</span>
                    </a>
                @endforeach
            </div>

            <div class="table-responsive">
                <table class="ob-table">
                    <thead>
                        <tr>
                            <th>Organization</th>
                            <th>Type</th>
                            <th>Submitted by</th>
                            <th>Submitted</th>
                            <th>Document</th>
                            <th class="text-end">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($organizations as $org)
                            <tr id="org-{{ $org->id }}">
                                <td>
                                    <div class="ad-who">
                                        <span class="ad-initial sq">{{ strtoupper(substr($org->org_name, 0, 1)) }}</span>
                                        <div style="min-width:0;">
                                            <div class="ad-name">{{ $org->org_name }}</div>
                                            <div class="ob-muted">{{ $org->city ?: 'No city given' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $typeLabels[$org->org_type] ?? ucfirst($org->org_type) }}</td>
                                <td>
                                    @if ($org->user)
                                        <a href="{{ route('admin.users.show', $org->user) }}" class="ad-name" style="font-weight:600;">{{ $org->user->name }}</a>
                                        <div class="ob-muted">{{ $org->user->email }}</div>
                                        @unless ($org->user->hasVerifiedEmail())
                                            <span class="ob-badge ob-badge-amber mt-1"><i class="ph ph-envelope-simple"></i> Email not confirmed</span>
                                        @endunless
                                    @else
                                        <span class="ob-muted">Deleted account</span>
                                    @endif
                                </td>
                                <td title="{{ $org->created_at->diffForHumans() }}">{{ $org->created_at->toDisplay()->format('M j, Y') }}</td>
                                <td>
                                    @if ($org->document_path)
                                        <a href="{{ route('admin.organizations.document', $org) }}" target="_blank" rel="noopener" class="ad-doc"><i class="ph ph-file-text"></i> Open</a>
                                    @else
                                        <span class="ob-muted">None</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if ($org->verification_status === 'pending')
                                        <div class="d-flex gap-2 justify-content-end">
                                            @if ($org->user?->hasVerifiedEmail())
                                                <form method="POST" action="{{ route('admin.organizations.approve', $org) }}">
                                                    @csrf
                                                    <button type="submit" class="ob-btn ob-btn-primary ob-btn-sm"><i class="ph ph-check"></i> Approve</button>
                                                </form>
                                            @else
                                                <button type="button" class="ob-btn ob-btn-primary ob-btn-sm" disabled title="The applicant has not confirmed their email yet"><i class="ph ph-check"></i> Approve</button>
                                            @endif
                                            <button type="button" class="ob-btn ob-btn-sm js-reject" data-bs-toggle="modal" data-bs-target="#rejectModal"
                                                    data-action="{{ route('admin.organizations.reject', $org) }}" data-name="{{ $org->org_name }}">Reject</button>
                                        </div>
                                    @elseif ($org->verification_status === 'approved')
                                        <div class="d-flex gap-2 justify-content-end align-items-center">
                                            <span class="ob-badge ob-badge-green"><i class="ph-fill ph-check-circle"></i> Approved</span>
                                            <button type="button" class="ob-btn ob-btn-sm js-suspend" data-bs-toggle="modal" data-bs-target="#suspendModal"
                                                    data-action="{{ route('admin.organizations.suspend', $org) }}" data-name="{{ $org->org_name }}"
                                                    data-open="{{ $openByOrg[$org->id] ?? 0 }}">Suspend</button>
                                        </div>
                                    @elseif ($org->verification_status === 'suspended')
                                        <div class="d-flex gap-2 justify-content-end align-items-center">
                                            <span class="ob-badge ob-badge-amber"><i class="ph-fill ph-pause-circle"></i> Suspended</span>
                                            <form method="POST" action="{{ route('admin.organizations.reinstate', $org) }}" data-confirm="Reinstate {{ $org->org_name }}? Its portal opens again and its team is told.">
                                                @csrf
                                                <button type="submit" class="ob-btn ob-btn-primary ob-btn-sm"><i class="ph ph-play"></i> Reinstate</button>
                                            </form>
                                        </div>
                                        <div class="ob-muted mt-1" style="max-width: 16rem; margin-left: auto;">
                                            {{ $org->suspension_reason }}
                                            @if ($org->suspended_at)<span class="d-block">Since {{ $org->suspended_at->toDisplay()->format('M j, Y') }}</span>@endif
                                        </div>
                                    @else
                                        <span class="ob-badge ob-badge-red"><i class="ph-fill ph-x-circle"></i> Rejected</span>
                                        @if ($org->rejection_note)
                                            <div class="ob-muted mt-1" style="max-width: 16rem; margin-left: auto;">{{ $org->rejection_note }}</div>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center ob-muted py-4">{{ ($status ?? null) ? 'No organizations with this status.' : 'No organizations have registered yet.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Reject with a reason the applicant will see -->
        <div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rejectModalTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" class="modal-content" id="rejectForm" style="border:0; border-radius:16px;">
                    @csrf
                    <div class="modal-header" style="border-bottom:1px solid var(--bl-neutral);">
                        <h2 class="modal-title" id="rejectModalTitle" style="font-weight:800; font-size:1.05rem;">Reject organization</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="ob-muted" id="rejectWho"></p>
                        <label class="ob-label" for="rejectNote">Reason (shown to the applicant)</label>
                        <textarea id="rejectNote" name="note" class="ob-input form-control" rows="3" maxlength="1000" placeholder="e.g. The license is expired. Please upload the current one."></textarea>
                        <div class="d-flex gap-2 justify-content-end mt-3">
                            <button type="button" class="ob-btn" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="ob-btn ob-btn-primary">Reject application</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Suspend with a reason the team will read in their email -->
        <div class="modal fade" id="suspendModal" tabindex="-1" aria-labelledby="suspendModalTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" class="modal-content" id="suspendForm" style="border:0; border-radius:16px;">
                    @csrf
                    <div class="modal-header" style="border-bottom:1px solid var(--bl-neutral);">
                        <h2 class="modal-title" id="suspendModalTitle" style="font-weight:800; font-size:1.05rem;">Suspend organization</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="ob-muted" id="suspendWho"></p>
                        <ul class="ob-muted ps-3 mb-3" style="font-size:.88rem;">
                            <li>Its portal closes for the owner and every staff member.</li>
                            <li>It stops appearing to donors and to people requesting blood.</li>
                            <li>Nothing is deleted, and you can reinstate it at any time.</li>
                        </ul>
                        <p class="ob-muted" id="suspendOpen" hidden></p>
                        <label class="ob-label" for="suspendReason">Reason (emailed to its team and kept in the audit log)</label>
                        <textarea id="suspendReason" name="reason" class="ob-input form-control" rows="3" minlength="5" maxlength="1000" required placeholder="e.g. Several reports that bags were released without the priority check."></textarea>
                        <div class="d-flex gap-2 justify-content-end mt-3">
                            <button type="button" class="ob-btn" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="ob-btn ob-btn-primary">Suspend organization</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

    </div>

    @push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        document.querySelectorAll('.js-suspend').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.getElementById('suspendForm').action = btn.dataset.action;
                document.getElementById('suspendWho').textContent = `${btn.dataset.name} will be suspended.`;
                const open = parseInt(btn.dataset.open || '0', 10);
                const note = document.getElementById('suspendOpen');
                note.hidden = open === 0;
                note.textContent = open === 0 ? '' : `${open} open request${open === 1 ? '' : 's'} sent to it will stay open until they expire, because its team cannot act on them while it is suspended.`;
                document.getElementById('suspendReason').value = '';
            });
        });

        document.querySelectorAll('.js-reject').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.getElementById('rejectForm').action = btn.dataset.action;
                document.getElementById('rejectWho').textContent = `${btn.dataset.name} will see this reason on their application page and can send a new document.`;
                document.getElementById('rejectNote').value = '';
            });
        });
    </script>
    @endpush

</x-layouts.admin>
