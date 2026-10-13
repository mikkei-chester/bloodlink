<x-landingPage.adminSidebar heading="Donor Verification" subheading="Review submitted blood donor cards">

    @php
        $current = request('status', '');
        $tabs = [
            '' => ['All', (int) $counts->sum()],
            'pending' => ['Pending', (int) ($counts['pending'] ?? 0)],
            'approved' => ['Verified', (int) ($counts['approved'] ?? 0)],
            'rejected' => ['Rejected', (int) ($counts['rejected'] ?? 0)],
        ];
        $isFiltered = request()->anyFilled(['q', 'blood_type', 'status']);
    @endphp

    <div class="ob">

        <div class="ob-head">
            <div class="me-auto">
                <div class="ob-eyebrow">Admin console</div>
                <h1>Donor cards</h1>
                <p class="ob-head-sub">
                    @if ($pendingCount > 0)
                        {{ $pendingCount }} card{{ $pendingCount === 1 ? '' : 's' }} waiting. Open the card, then verify or reject it.
                    @else
                        No donor cards are waiting for review.
                    @endif
                </p>
            </div>
        </div>

        @include('admin.partials.ui')

        <div class="ob-panel">
            <div class="ad-tabs">
                @foreach ($tabs as $key => [$label, $count])
                    <a href="{{ route('admin.donors.index', array_filter(['status' => $key, 'q' => request('q'), 'blood_type' => request('blood_type')])) }}" class="ad-tab {{ $current === $key ? 'active' : '' }}" @if ($current === $key) aria-current="true" @endif>
                        {{ $label }} <span class="cnt">{{ $count }}</span>
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('admin.donors.index') }}" class="ad-toolbar">
                <input type="hidden" name="status" value="{{ $current }}">
                <input type="search" name="q" class="ob-input form-control search" value="{{ request('q') }}" placeholder="Search by name or email..." aria-label="Search by name or email">
                <select name="blood_type" class="ob-input form-select" style="width:auto;" aria-label="Blood type">
                    <option value="">All blood types</option>
                    @foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $type)
                        <option value="{{ $type }}" @selected(request('blood_type') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
                <button type="submit" class="ob-btn ob-btn-primary"><i class="bi bi-funnel"></i> Filter</button>
                @if ($isFiltered)
                    <a href="{{ route('admin.donors.index') }}" class="ob-btn">Clear</a>
                @endif
            </form>

            <div class="table-responsive">
                <table class="ob-table">
                    <thead>
                        <tr>
                            <th>Donor</th>
                            <th>Blood type</th>
                            <th>Submitted</th>
                            <th>Card</th>
                            <th class="text-end">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($donors as $donor)
                            <tr>
                                <td>
                                    <div class="ad-who">
                                        <span class="ad-initial">{{ strtoupper(substr($donor->user->name ?? '?', 0, 1)) }}</span>
                                        <div style="min-width:0;">
                                            @if ($donor->user)
                                                <a href="{{ route('admin.users.show', $donor->user) }}" class="ad-name">{{ $donor->user->name }}</a>
                                                <div class="ob-muted">{{ $donor->user->email }}</div>
                                            @else
                                                <span class="ob-muted">Deleted account</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td><span class="ob-bt">{{ $donor->blood_type }}</span></td>
                                <td title="{{ $donor->created_at->diffForHumans() }}">{{ $donor->created_at->toDisplay()->format('M j, Y') }}</td>
                                <td>
                                    @if ($donor->id_document_path)
                                        <a href="{{ route('admin.donors.document', $donor) }}" target="_blank" rel="noopener" class="ad-doc"><i class="bi bi-file-earmark-text"></i> Open</a>
                                    @else
                                        <span class="ob-muted">None uploaded</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if ($donor->verification_status === 'pending')
                                        <div class="d-flex gap-2 justify-content-end">
                                            <form method="POST" action="{{ route('admin.donors.approve', $donor) }}">
                                                @csrf
                                                <button type="submit" class="ob-btn ob-btn-primary ob-btn-sm"><i class="bi bi-check-lg"></i> Verify</button>
                                            </form>
                                            <button type="button" class="ob-btn ob-btn-sm js-reject" data-bs-toggle="modal" data-bs-target="#rejectModal"
                                                    data-action="{{ route('admin.donors.reject', $donor) }}" data-name="{{ $donor->user->name ?? 'this donor' }}">Reject</button>
                                        </div>
                                    @elseif ($donor->verification_status === 'approved')
                                        <span class="ob-badge ob-badge-green"><i class="bi bi-check-circle-fill"></i> Verified</span>
                                        @if ($donor->verifier)
                                            <div class="ob-muted mt-1">by {{ $donor->verifier->name }}</div>
                                        @endif
                                    @else
                                        <span class="ob-badge ob-badge-red"><i class="bi bi-x-circle-fill"></i> Rejected</span>
                                        @if ($donor->rejection_note)
                                            <div class="ob-muted mt-1" style="max-width: 16rem; margin-left: auto;">{{ $donor->rejection_note }}</div>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center ob-muted py-4">{{ $isFiltered ? 'No donor cards match these filters.' : 'No donor cards have been submitted yet.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3 ob-pagination">{{ $donors->links() }}</div>

        <!-- Reject with an optional reason -->
        <div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rejectModalTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" class="modal-content" id="rejectForm" style="border:0; border-radius:16px;">
                    @csrf
                    <div class="modal-header" style="border-bottom:1px solid #F1EDE9;">
                        <h2 class="modal-title" id="rejectModalTitle" style="font-weight:800; font-size:1.05rem;">Reject donor card</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="ob-muted" id="rejectWho"></p>
                        <label class="ob-label" for="rejectNote">Reason (optional, shown to the donor)</label>
                        <textarea id="rejectNote" name="note" class="ob-input form-control" rows="3" maxlength="1000" placeholder="e.g. The photo of the card is unreadable."></textarea>
                        <div class="d-flex gap-2 justify-content-end mt-3">
                            <button type="button" class="ob-btn" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="ob-btn ob-btn-primary">Reject card</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

    </div>

    @push('scripts')
    <script>
        document.querySelectorAll('.js-reject').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.getElementById('rejectForm').action = btn.dataset.action;
                document.getElementById('rejectWho').textContent = `${btn.dataset.name} will be told their card was not accepted and can submit a new one.`;
                document.getElementById('rejectNote').value = '';
            });
        });
    </script>
    @endpush

</x-landingPage.adminSidebar>
