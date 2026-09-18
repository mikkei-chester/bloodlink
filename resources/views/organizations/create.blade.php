<x-app-layout>
    <div class="container py-4">
        <h1 class="h3 mb-4">Register Your Organization</h1>

        <div class="card shadow-sm" style="max-width: 520px;">
            <div class="card-body">
                <p class="text-muted small mb-4">
                    Register your hospital, blood bank, or organization to be verified.
                    Once approved, requesters will be able to target your organization directly,
                    and your posts will carry a "Verified" badge.
                </p>

                <form method="POST" action="{{ route('organizations.store') }}" enctype="multipart/form-data">
                    @csrf

                    <div class="mb-3">
                        <x-input-label for="org_name" value="Organization name" />
                        <x-text-input id="org_name" name="org_name" class="form-control" value="{{ old('org_name') }}" required />
                        <x-input-error :messages="$errors->get('org_name')" class="mt-1" />
                    </div>

                    <div class="mb-3">
                        <x-input-label for="org_type" value="Organization type" />
                        <select id="org_type" name="org_type" class="form-select" required>
                            <option value="">Select...</option>
                            <option value="hospital" {{ old('org_type') === 'hospital' ? 'selected' : '' }}>Hospital</option>
                            <option value="blood_bank" {{ old('org_type') === 'blood_bank' ? 'selected' : '' }}>Blood Bank</option>
                            <option value="ngo" {{ old('org_type') === 'ngo' ? 'selected' : '' }}>NGO</option>
                            <option value="other" {{ old('org_type') === 'other' ? 'selected' : '' }}>Other</option>
                        </select>
                        <x-input-error :messages="$errors->get('org_type')" class="mt-1" />
                    </div>

                    <div class="row mb-3">
                        <div class="col-6">
                            <x-input-label for="latitude" value="Latitude (optional)" />
                            <x-text-input id="latitude" name="latitude" type="number" step="any" class="form-control" value="{{ old('latitude') }}" placeholder="e.g. 7.3172" />
                        </div>
                        <div class="col-6">
                            <x-input-label for="longitude" value="Longitude (optional)" />
                            <x-text-input id="longitude" name="longitude" type="number" step="any" class="form-control" value="{{ old('longitude') }}" placeholder="e.g. 125.6203" />
                        </div>
                        <div class="form-text">Used later for nearest-facility search. Can be left blank for now.</div>
                    </div>

                    <div class="mb-4">
                        <x-input-label for="document" value="Verification document" />
                        <input type="file" id="document" name="document" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                        <div class="form-text">Business permit, DOH accreditation, or similar proof. PDF or image, max 5MB.</div>
                        <x-input-error :messages="$errors->get('document')" class="mt-1" />
                    </div>

                    <x-primary-button class="w-100">Submit for verification</x-primary-button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>