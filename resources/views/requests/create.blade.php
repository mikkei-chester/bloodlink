<x-app-layout>
    <div class="container py-4">
        <h1 class="h3 mb-4">Post a Blood Request</h1>

        <div class="card shadow-sm" style="max-width: 480px;">
            <div class="card-body">
                <form method="POST" action="{{ route('requests.store') }}">
                    @csrf

                    <div class="mb-3">
                        <x-input-label for="blood_type_needed" value="Blood type needed" />
                        <select id="blood_type_needed" name="blood_type_needed" class="form-select" required>
                            <option value="">Select...</option>
                            @foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $type)
                                <option value="{{ $type }}" {{ old('blood_type_needed') === $type ? 'selected' : '' }}>{{ $type }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('blood_type_needed')" class="mt-1" />
                    </div>

                    <div class="row mb-3">
                        <div class="col-6">
                            <x-input-label for="units_needed" value="Units needed" />
                            <x-text-input id="units_needed" name="units_needed" type="number" class="form-control" value="{{ old('units_needed', 1) }}" min="1" required />
                            <x-input-error :messages="$errors->get('units_needed')" class="mt-1" />
                        </div>
                        <div class="col-6">
                            <x-input-label for="urgency" value="Urgency" />
                            <select id="urgency" name="urgency" class="form-select" required>
                                <option value="critical" {{ old('urgency') === 'critical' ? 'selected' : '' }}>Critical</option>
                                <option value="medium" {{ old('urgency') === 'medium' ? 'selected' : '' }}>Medium</option>
                                <option value="low" {{ old('urgency') === 'low' ? 'selected' : '' }}>Low</option>
                            </select>
                            <x-input-error :messages="$errors->get('urgency')" class="mt-1" />
                        </div>
                    </div>

                    <div class="mb-3">
                        <x-input-label for="hospital_location" value="Hospital / location" />
                        <x-text-input id="hospital_location" name="hospital_location" class="form-control" value="{{ old('hospital_location') }}" placeholder="e.g. City General Hospital" required />
                        <x-input-error :messages="$errors->get('hospital_location')" class="mt-1" />
                    </div>

                    <div class="row mb-3">
                        <div class="col-6">
                            <x-input-label for="city" value="City" />
                            <x-text-input id="city" name="city" class="form-control" value="{{ old('city') }}" required />
                            <x-input-error :messages="$errors->get('city')" class="mt-1" />
                        </div>
                        <div class="col-6">
                            <x-input-label for="province" value="Province (optional)" />
                            <x-text-input id="province" name="province" class="form-control" value="{{ old('province') }}" />
                        </div>
                    </div>

                    <div class="mb-4">
                        <x-input-label for="notes" value="Notes (optional)" />
                        <textarea id="notes" name="notes" class="form-control" rows="3" placeholder="e.g. needed before Friday surgery">{{ old('notes') }}</textarea>
                        <x-input-error :messages="$errors->get('notes')" class="mt-1" />
                    </div>

                    <x-primary-button class="w-100">Post request</x-primary-button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>