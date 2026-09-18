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

    <!-- ... existing blood_type_needed, units_needed, urgency, hospital_location, city, province, notes fields stay exactly as before ... -->

    <div class="mb-3">
        <x-input-label for="document" value="Doctor's requirement / proof document" />
        <input type="file" id="document" name="document" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
        <div class="form-text">PDF or image, max 5MB. This confirms the blood need with the blood bank.</div>
        <x-input-error :messages="$errors->get('document')" class="mt-1" />
    </div>

    <x-primary-button class="w-100">Post request</x-primary-button>
</form>