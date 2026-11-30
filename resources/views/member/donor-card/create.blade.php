<x-guest-layout>
    <link rel="stylesheet" href="{{ asset('css/landingPage.css') }}">

    <div class="auth-shell">
        <div class="auth-brand col-lg-5 d-none d-lg-flex">
            <div class="bg-shape" style="width:260px; height:260px; top:-80px; left:-80px;"></div>
            <div class="bg-shape" style="width:340px; height:340px; bottom:-120px; right:-100px;"></div>

            <a href="{{ url('/') }}" class="d-flex align-items-center gap-2 text-white fw-bold text-decoration-none" style="position:relative; z-index:1;">
                <x-brand-mark size="32" style="color:#fff;" />
                <span>{{ strtoupper(config('app.name', 'BloodLink')) }}</span>
            </a>

            <div style="flex:1;"></div>

            <div class="quote-card" style="position:relative; z-index:1;">
                <span class="d-block fw-bold mb-1" style="font-size:2rem; line-height:1; color:rgba(255,255,255,.4);">&ldquo;</span>
                <p class="small mb-0" style="opacity:.9;">One donation can save up to three lives.</p>
            </div>
        </div>

        <div class="auth-form-panel col-lg-7 col-12">
            <div class="auth-card">
                <h2 class="fw-bold mb-1">Become a Donor</h2>
                <p class="text-secondary mb-4">Hi {{ auth()->user()->name }}, let's get your donor card verified.</p>

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <strong>Please fix the following:</strong>
                        <ul class="mb-0 mt-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('donors.store') }}" enctype="multipart/form-data">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="dcBloodType">Blood Type <span class="text-danger">*</span></label>
                        <select id="dcBloodType" name="blood_type" class="form-select" required>
                            <option value="">Select blood type</option>
                            @foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $type)
                                <option value="{{ $type }}" {{ old('blood_type') === $type ? 'selected' : '' }}>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="dcLastDonation">Last Donation Date (optional)</label>
                        <input type="date" id="dcLastDonation" name="last_donation_date" class="form-control" value="{{ old('last_donation_date') }}">
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-semibold" for="dcDocument">Verification Document (ID / donor card) <span class="text-danger">*</span></label>
                        <input type="file" id="dcDocument" name="id_document" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                        <div class="form-text small">PDF, JPG, or PNG · Max 5MB</div>
                    </div>

                    <button type="submit" class="btn btn-brand fw-bold w-100 py-2 rounded-3">Submit for Verification</button>
                </form>
            </div>
        </div>
    </div>
</x-guest-layout>