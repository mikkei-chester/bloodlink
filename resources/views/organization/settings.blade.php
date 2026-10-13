<x-landingPage.orgSidebar heading="Organization Settings" subheading="Update your organization's profile information">

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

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

    <div class="card p-4" style="max-width: 720px;">
        <form method="POST" action="{{ route('organization.settings.update') }}">
            @csrf
            @method('PATCH')

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Organization Name</label>
                    <input type="text" name="org_name" class="form-control" value="{{ old('org_name', $org->org_name) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">City</label>
                    <input type="text" name="city" class="form-control" value="{{ old('city', $org->city) }}" required>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Contact Number</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone', $org->phone) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Representative</label>
                    <input type="text" name="representative" class="form-control" value="{{ old('representative', $org->representative) }}" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-semibold">Position / Role</label>
                <input type="text" name="position" class="form-control" value="{{ old('position', $org->position) }}" required>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-semibold">Description</label>
                <textarea name="description" class="form-control" rows="3">{{ old('description', $org->description) }}</textarea>
            </div>

            @if ($org->has_blood_storage)
                <hr class="my-4">
                <p class="fw-semibold mb-3">Storage Facility Details</p>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Facility Name</label>
                        <input type="text" name="facility_name" class="form-control" value="{{ old('facility_name', $org->facility_name) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Facility Type</label>
                        <input type="text" name="facility_type" class="form-control" value="{{ old('facility_type', $org->facility_type) }}">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Facility Address</label>
                    <input type="text" name="facility_address" class="form-control" value="{{ old('facility_address', $org->facility_address) }}">
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Facility Contact</label>
                        <input type="text" name="facility_contact" class="form-control" value="{{ old('facility_contact', $org->facility_contact) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Responsible Person</label>
                        <input type="text" name="facility_person" class="form-control" value="{{ old('facility_person', $org->facility_person) }}">
                    </div>
                </div>
            @endif

            <button type="submit" class="btn btn-primary fw-bold mt-2">Save Changes</button>
        </form>
    </div>

</x-landingPage.orgSidebar>