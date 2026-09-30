<x-landingPage.sidebar heading="Request Blood" subheading="Post a blood request to a verified blood bank">

    <!-- @php
    $facilities = $organizations;
    @endphp  -->

    <style>
        .rq-card { background:#fff; border:1px solid #EFEAE6; border-radius:16px; padding:1.75rem; max-width:720px; }
        .rq-card .form-label { font-weight:600; font-size:.88rem; color:#3d2b29; }
        .rq-card .form-control, .rq-card .form-select, .rq-card textarea {
            border:1px solid #E4E1DC; border-radius:10px; padding:.6rem .85rem; font-size:.9rem;
        }
        .rq-card .form-control:focus, .rq-card .form-select:focus, .rq-card textarea:focus {
            border-color:#7A231D; box-shadow:0 0 0 3px rgba(122,35,29,.12); outline:0;
        }
        .rq-submit { background:#7A231D; border:0; color:#fff; border-radius:10px; padding:.75rem 1.5rem; font-weight:700; font-size:.95rem; width:100%; }
        .rq-submit:hover { background:#611B16; color:#fff; }
    </style>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="rq-card">
        <form method="POST" action="{{ route('requests.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="mb-3">
                <x-input-label for="organization_id" value="Blood bank / organization" />
                <select id="organization_id" name="organization_id" class="form-select" required>
                    <option value="">Select a verified blood bank...</option>
                    @foreach ($organizations as $org)
                        <option value="{{ $org->id }}" {{ old('organization_id') == $org->id ? 'selected' : '' }}>
                            {{ $org->org_name }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('organization_id')" class="mt-1" />
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <x-input-label for="blood_type_needed" value="Blood type needed" />
                    <select id="blood_type_needed" name="blood_type_needed" class="form-select" required>
                        <option value="">Select blood type</option>
                        @foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $type)
                            <option value="{{ $type }}" {{ old('blood_type_needed') === $type ? 'selected' : '' }}>{{ $type }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('blood_type_needed')" class="mt-1" />
                </div>
                <div class="col-md-6">
                    <x-input-label for="units_needed" value="Units needed" />
                    <input type="number" id="units_needed" name="units_needed" class="form-control" min="1" value="{{ old('units_needed', 1) }}" required>
                    <x-input-error :messages="$errors->get('units_needed')" class="mt-1" />
                </div>
            </div>

            <div class="mb-3">
                <x-input-label for="urgency" value="Urgency" />
                <select id="urgency" name="urgency" class="form-select" required>
                    <option value="">Select urgency</option>
                    <option value="low" {{ old('urgency') === 'low' ? 'selected' : '' }}>Low</option>
                    <option value="medium" {{ old('urgency') === 'medium' ? 'selected' : '' }}>Medium</option>
                    <option value="critical" {{ old('urgency') === 'critical' ? 'selected' : '' }}>Critical</option>
                </select>
                <x-input-error :messages="$errors->get('urgency')" class="mt-1" />
            </div>

            <div class="mb-3">
                <x-input-label for="hospital_location" value="Hospital / patient location" />
                <input type="text" id="hospital_location" name="hospital_location" class="form-control" value="{{ old('hospital_location') }}" placeholder="e.g. Cebu City Medical Center, Room 204" required>
                <x-input-error :messages="$errors->get('hospital_location')" class="mt-1" />
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <x-input-label for="city" value="City" />
                    <input type="text" id="city" name="city" class="form-control" value="{{ old('city') }}" required>
                    <x-input-error :messages="$errors->get('city')" class="mt-1" />
                </div>
                <div class="col-md-6">
                    <x-input-label for="province" value="Province (optional)" />
                    <input type="text" id="province" name="province" class="form-control" value="{{ old('province') }}">
                    <x-input-error :messages="$errors->get('province')" class="mt-1" />
                </div>
            </div>

            <div class="mb-3">
                <x-input-label for="notes" value="Additional notes (optional)" />
                <textarea id="notes" name="notes" class="form-control" rows="3">{{ old('notes') }}</textarea>
                <x-input-error :messages="$errors->get('notes')" class="mt-1" />
            </div>

            <div class="mb-4">
                <x-input-label for="document" value="Doctor's requirement / proof document" />
                <input type="file" id="document" name="document" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                <div class="form-text">PDF or image, max 5MB. This confirms the blood need with the blood bank.</div>
                <x-input-error :messages="$errors->get('document')" class="mt-1" />
            </div>

            <button type="submit" class="rq-submit">Post Request</button>
        </form>
    </div>

</x-landingPage.sidebar>