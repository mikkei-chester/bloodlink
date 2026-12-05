<x-layouts.member heading="Become a Donor" subheading="Send your donor card so blood banks can count on you">

    @include('member.partials.ui')

    <style>
        .dc-layout { display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 1.25rem; align-items: start; max-width: 60rem; }
        @media (max-width: 991.98px) { .dc-layout { grid-template-columns: minmax(0, 1fr); } }

        .dc-hero { display: flex; align-items: center; gap: .9rem; margin-bottom: 1.25rem; }
        .dc-hero-icon { width: 52px; height: 52px; border-radius: 14px; flex-shrink: 0; background: var(--bl-crimson); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }
        .dc-hero h1 { font-weight: 800; font-size: 1.45rem; margin: 0; letter-spacing: -.01em; }

        .dc-field + .dc-field { margin-top: 1.1rem; }
        .dc-field .form-select, .dc-field .form-control { max-width: 22rem; }

        /* The file input inside a dashed box, so it reads as "put a file here" */
        .dc-drop { border: 1.5px dashed var(--bl-border-strong); border-radius: 12px; background: var(--bl-inset); padding: 1rem 1.1rem; display: flex; align-items: center; gap: .9rem; flex-wrap: wrap; }
        .dc-drop:focus-within { border-color: var(--bl-crimson); }
        .dc-drop > i { font-size: 1.6rem; color: var(--bl-crimson-accent); }
        .dc-drop .form-control { flex: 1 1 220px; max-width: none; background: #fff; }

        .dc-actions { display: flex; align-items: center; gap: .75rem; flex-wrap: wrap; margin-top: 1.5rem; padding-top: 1.1rem; border-top: 1px solid var(--bl-divider); }
        .dc-note { font-size: .84rem; color: var(--bl-text-2); background: var(--bl-inset); border-radius: 10px; padding: .75rem .9rem; margin-top: .9rem; }
    </style>

    <div class="ob">
        <div class="dc-hero">
            <span class="dc-hero-icon" aria-hidden="true"><i class="ph-fill ph-identification-card"></i></span>
            <div>
                <div class="ob-eyebrow">Donor card</div>
                <h1>{{ $rejected ? 'Send a new donor card' : 'Become a Donor' }}</h1>
                <p class="ob-head-sub">Hi {{ auth()->user()->name }}, let's get your donor card verified.</p>
            </div>
        </div>

        @if ($rejected)
            <div class="ob-alert ob-alert-warning" role="note">
                <i class="ph-fill ph-warning"></i>
                <span>
                    Your last donor card was not approved.
                    @if ($rejected->rejection_note) <strong>Reason:</strong> {{ $rejected->rejection_note }} @endif
                    Send a new one below.
                </span>
            </div>
        @endif

        <div class="dc-layout">
            <section class="ob-panel">
                <form method="POST" action="{{ route('donors.store') }}" enctype="multipart/form-data">
                    @csrf

                    <div class="dc-field">
                        <label class="ob-label" for="dcBloodType">Blood type <span class="text-danger">*</span></label>
                        <select id="dcBloodType" name="blood_type" class="form-select ob-input" required>
                            <option value="">Select blood type</option>
                            @foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $type)
                                <option value="{{ $type }}" @selected(old('blood_type', $rejected?->blood_type) === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                        <div class="ob-hint">As written on your donor card or lab result.</div>
                    </div>

                    <div class="dc-field">
                        <label class="ob-label" for="dcLastDonation">Last donation date <span class="ob-muted">(optional)</span></label>
                        <input type="date" id="dcLastDonation" name="last_donation_date" class="form-control ob-input"
                               value="{{ old('last_donation_date', $rejected?->last_donation_date?->format('Y-m-d')) }}"
                               max="{{ now()->localDate()->toDateString() }}">
                        <div class="ob-hint">Leave empty if you have never donated. It sets when you can give again.</div>
                    </div>

                    <div class="dc-field">
                        <label class="ob-label" for="dcDocument">Verification document <span class="text-danger">*</span></label>
                        <div class="dc-drop">
                            <i class="ph ph-file-arrow-up" aria-hidden="true"></i>
                            <input type="file" id="dcDocument" name="id_document" class="form-control ob-input" accept=".pdf,.jpg,.jpeg,.png" required aria-describedby="dcDocumentHint">
                        </div>
                        <div class="ob-hint" id="dcDocumentHint">A photo or scan of your ID or donor card. PDF, JPG or PNG, up to 5 MB.</div>
                    </div>

                    <div class="dc-actions">
                        <button type="submit" class="ob-btn ob-btn-primary"><i class="ph ph-paper-plane-tilt"></i> Submit for Verification</button>
                        <a href="{{ route('dashboard') }}" class="ob-btn">Cancel</a>
                    </div>
                </form>
            </section>

            <aside class="ob-panel">
                <div class="ob-panel-head"><h2 class="ob-panel-title"><i class="ph ph-list-checks"></i> What happens next</h2></div>
                <ol class="mb-steps">
                    <li class="current"><span class="dot">1</span><div><strong>You send your card</strong>Blood type and a document.</div></li>
                    <li><span class="dot">2</span><div><strong>BloodLink reviews it</strong>You get a notification when it is decided.</div></li>
                    <li><span class="dot">3</span><div><strong>Or you donate first</strong>Your card is verified the first time a blood bank records your donation.</div></li>
                </ol>
                <div class="dc-note">
                    <strong>No need to wait.</strong> While your card is pending you can already sign up for drives, offer to help with open requests and get alerts when your type is needed nearby.
                </div>
            </aside>
        </div>
    </div>

</x-layouts.member>
