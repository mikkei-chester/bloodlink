<x-layouts.organization heading="Organization Settings" subheading="Update your organization's profile information">

    @php
        $typeLabels = ['hospital' => 'Hospital', 'blood_bank' => 'Blood bank', 'ngo' => 'NGO', 'other' => 'Organization'];
        $statusBadge = [
            'approved' => ['Verified', 'ob-badge-green', 'bi-patch-check-fill'],
            'pending' => ['Pending review', 'ob-badge-amber', 'bi-hourglass-split'],
            'rejected' => ['Not approved', 'ob-badge-red', 'bi-x-circle-fill'],
        ][$org->verification_status] ?? ['Pending review', 'ob-badge-amber', 'bi-hourglass-split'];
    @endphp

    <div class="ob" style="max-width: 68rem; margin: 0 auto;">

        <div class="ob-head">
            <x-avatar :user="auth()->user()" :fallback="$org->org_name" class="ob-avatar" />
            <div class="me-auto">
                <div class="ob-eyebrow">Organization settings</div>
                <h1>{{ $org->org_name }}</h1>
                <p class="ob-head-sub">
                    {{ collect([$typeLabels[$org->org_type] ?? 'Organization', $org->city])->filter()->join(' · ') }}
                    <span class="ob-badge {{ $statusBadge[1] }} ms-1"><i class="{{ \App\Support\Icons::classes($statusBadge[2]) }}"></i> {{ $statusBadge[0] }}</span>
                </p>
            </div>
            <a href="{{ route('organization.staff.index') }}" class="ob-btn"><i class="ph ph-users"></i> Staff</a>
            <a href="{{ route('profile.edit') }}" class="ob-btn"><i class="ph ph-user-gear"></i> Account settings</a>
        </div>

        @include('organization.partials.ui')

        @php $canEdit = auth()->user()->canManageOrganization(); @endphp
        @unless ($canEdit)
            <div class="ob-alert ob-alert-warning" role="note"><i class="ph ph-lock"></i>
                <span>Only the owner and managers can change these details. Ask one of them if something is out of date.</span></div>
        @endunless

        <form method="POST" action="{{ route('organization.settings.update') }}">
            @csrf
            @method('PATCH')
            <fieldset @disabled(! $canEdit) class="border-0 p-0 m-0">

            <div class="row g-3 mb-3">
                <!-- Organization -->
                <div class="col-lg-6">
                    <div class="ob-panel h-100">
                        <p class="ob-panel-title mb-1"><i class="ph ph-buildings"></i> Organization</p>
                        <p class="ob-muted mb-3">The name and description donors and requesters see.</p>

                        <div class="mb-3">
                            <label class="ob-label" for="orgName">Organization name</label>
                            <input type="text" id="orgName" name="org_name" class="ob-input form-control" value="{{ old('org_name', $org->org_name) }}" required>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label class="ob-label" for="orgCity">City</label>
                                <input type="text" id="orgCity" name="city" class="ob-input form-control" value="{{ old('city', $org->city) }}" required list="ph-places" autocomplete="off">
                                @include('partials.place-options')
                            </div>
                            <div class="col-sm-6">
                                <label class="ob-label" for="orgPhone">Contact number</label>
                                <input type="text" id="orgPhone" name="phone" class="ob-input form-control" value="{{ old('phone', $org->phone) }}" required>
                            </div>
                        </div>
                        <div>
                            <label class="ob-label" for="orgDescription">Description</label>
                            <textarea id="orgDescription" name="description" class="ob-input form-control" rows="4">{{ old('description', $org->description) }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Representative -->
                <div class="col-lg-6">
                    <div class="ob-panel {{ $org->has_blood_storage ? 'mb-3' : '' }}">
                        <p class="ob-panel-title mb-1"><i class="ph ph-identification-badge"></i> Representative</p>
                        <p class="ob-muted mb-3">The person who answers for this organization.</p>

                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="ob-label" for="orgRep">Name</label>
                                <input type="text" id="orgRep" name="representative" class="ob-input form-control" value="{{ old('representative', $org->representative) }}" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="ob-label" for="orgPosition">Position / role</label>
                                <input type="text" id="orgPosition" name="position" class="ob-input form-control" value="{{ old('position', $org->position) }}" required>
                            </div>
                        </div>
                    </div>

                    @if ($org->has_blood_storage)
                        <div class="ob-panel">
                            <p class="ob-panel-title mb-1"><i class="ph ph-thermometer-cold"></i> Storage facility</p>
                            <p class="ob-muted mb-3">Where blood is kept. The address is shown on drive pages.</p>

                            <div class="row g-3 mb-3">
                                <div class="col-sm-6">
                                    <label class="ob-label" for="facName">Facility name</label>
                                    <input type="text" id="facName" name="facility_name" class="ob-input form-control" value="{{ old('facility_name', $org->facility_name) }}">
                                </div>
                                <div class="col-sm-6">
                                    <label class="ob-label" for="facType">Facility type</label>
                                    <input type="text" id="facType" name="facility_type" class="ob-input form-control" value="{{ old('facility_type', $org->facility_type) }}">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="ob-label" for="facAddress">Facility address</label>
                                <input type="text" id="facAddress" name="facility_address" class="ob-input form-control" value="{{ old('facility_address', $org->facility_address) }}">
                            </div>
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <label class="ob-label" for="facContact">Facility contact</label>
                                    <input type="text" id="facContact" name="facility_contact" class="ob-input form-control" value="{{ old('facility_contact', $org->facility_contact) }}">
                                </div>
                                <div class="col-sm-6">
                                    <label class="ob-label" for="facPerson">Responsible person</label>
                                    <input type="text" id="facPerson" name="facility_person" class="ob-input form-control" value="{{ old('facility_person', $org->facility_person) }}">
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="d-flex justify-content-end">
                <button type="submit" class="ob-btn ob-btn-primary"><i class="ph ph-check"></i> Save changes</button>
            </div>
            </fieldset>
        </form>

    </div>

</x-layouts.organization>
