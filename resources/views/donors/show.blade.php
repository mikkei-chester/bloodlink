<x-guest-layout>
    <link rel="stylesheet" href="{{ asset('css/landingPage.css') }}">

    <style>
        .org-status-shell { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 2rem 1rem; background: #FAF3F1; }
        .org-status-card { max-width: 560px; width: 100%; background: #fff; border-radius: 20px; padding: 2.5rem; box-shadow: 0 20px 50px rgba(122,35,29,.08); text-align: center; }
        .org-status-icon { width: 72px; height: 72px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.3rem; }
        .org-status-icon.pending { background: #fff3d6; color: #9a6b00; }
        .org-status-icon.approved { background: #e4f3e7; color: #2e7d42; }
        .org-status-icon.rejected { background: #fbe1e0; color: #a6322f; }
        .org-status-badge { display: inline-flex; align-items: center; gap: .4rem; font-size: .78rem; font-weight: 700; padding: .35rem .9rem; border-radius: 999px; margin-bottom: 1rem; }
        .org-status-badge.pending { background: #fff3d6; color: #9a6b00; }
        .org-status-badge.approved { background: #e4f3e7; color: #2e7d42; }
        .org-status-badge.rejected { background: #fbe1e0; color: #a6322f; }
        .org-detail-row { display: flex; justify-content: space-between; padding: .65rem 0; border-bottom: 1px dashed #f0e6e5; font-size: .9rem; text-align: left; }
        .org-detail-row:last-child { border-bottom: 0; }
        .org-detail-row .k { color: #8b7f7d; }
        .org-detail-row .v { font-weight: 600; color: #3d2b29; }
    </style>

    <div class="org-status-shell">
        <div class="org-status-card">

            @if (session('success'))
                <div class="alert alert-success mb-4">{{ session('success') }}</div>
            @endif

            @if ($donor->verification_status === 'pending')
                <div class="org-status-icon pending">
                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                </div>
                <span class="org-status-badge pending">Pending Verification</span>
                <h2 class="fw-bold mb-2">You're almost there!</h2>
                <p class="text-secondary mb-4">
                    <strong>{{ $donor->user->name }}</strong>'s donor card has been submitted and is now awaiting admin review.
                    We'll notify you as soon as it's approved.
                </p>

            @elseif ($donor->verification_status === 'approved')
                <div class="org-status-icon approved">
                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 6 9 17l-5-5"/></svg>
                </div>
                <span class="org-status-badge approved">Verified Donor</span>
                <h2 class="fw-bold mb-2">You're verified!</h2>
                <p class="text-secondary mb-4">
                    <strong>{{ $donor->user->name }}</strong> is now a verified donor on {{ config('app.name', 'BloodLink') }}. Thank you for saving lives.
                </p>

            @else
                <div class="org-status-icon rejected">
                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </div>
                <span class="org-status-badge rejected">Not Approved</span>
                <h2 class="fw-bold mb-2">Donor card not approved</h2>
                <p class="text-secondary mb-4">
                    Unfortunately, this donor card wasn't approved.
                    @if ($donor->rejection_note)
                        <br><em>{{ $donor->rejection_note }}</em>
                    @endif
                </p>
                @if ($donor->user_id === auth()->id())
                    <a href="{{ route('donors.create') }}" class="btn btn-brand fw-bold mb-4">Submit a new donor card</a>
                @endif
            @endif

            <div class="text-start mb-4">
                <div class="org-detail-row"><span class="k">Blood Type</span><span class="v">{{ $donor->blood_type }}</span></div>
                @if ($donor->last_donation_date)
                    <div class="org-detail-row"><span class="k">Last Donation</span><span class="v">{{ $donor->last_donation_date->format('M j, Y') }}</span></div>
                @endif
                <div class="org-detail-row"><span class="k">Submitted</span><span class="v">{{ $donor->created_at->diffForHumans() }}</span></div>
            </div>

            @if ($donor->verification_status === 'approved')
                <a href="{{ route('dashboard') }}" class="btn btn-brand fw-bold w-100 py-2 rounded-3">Go to your dashboard</a>
            @else
                <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary fw-bold w-100 py-2 rounded-3">Back to dashboard</a>
            @endif

        </div>
    </div>
</x-guest-layout>