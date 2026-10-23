{{--
    The details donors see about a drive: address, contact, target blood types and notes.
    Used by the new-drive form and the drive page's "Edit details". Optional $drive fills in saved values.
--}}
@php
    $drive = $drive ?? null;
    $chosenTypes = old('blood_types', $drive?->bloodTypes->pluck('blood_type')->all() ?? []);
@endphp

<div class="mb-3">
    <label class="ob-label" for="driveAddress">Street address <span class="ob-muted fw-normal">(optional)</span></label>
    <input type="text" id="driveAddress" name="address" value="{{ old('address', $drive?->address) }}" class="ob-input form-control" maxlength="255" placeholder="e.g. Barangay Hall, Rizal St., Gredu">
</div>

<div class="row g-2 mb-3">
    <div class="col-sm-6">
        <label class="ob-label" for="driveContactName">Contact person <span class="ob-muted fw-normal">(optional)</span></label>
        <input type="text" id="driveContactName" name="contact_name" value="{{ old('contact_name', $drive?->contact_name) }}" class="ob-input form-control" maxlength="120">
    </div>
    <div class="col-sm-6">
        <label class="ob-label" for="driveContactPhone">Contact number <span class="ob-muted fw-normal">(optional)</span></label>
        <input type="text" id="driveContactPhone" name="contact_phone" value="{{ old('contact_phone', $drive?->contact_phone) }}" class="ob-input form-control" maxlength="30">
    </div>
    <div class="col-12"><div class="ob-hint">Shown to donors. Leave empty to show your organization's number.</div></div>
</div>

<fieldset class="mb-3">
    <legend class="ob-label mb-1" style="font-size: inherit;">Blood types this drive is asking for <span class="ob-muted fw-normal">(optional)</span></legend>
    <div class="d-flex flex-wrap gap-3">
        @foreach (\App\Support\DriveBloodTypes::ALL as $type)
            <label class="d-inline-flex align-items-center gap-1" style="font-size:.9rem;">
                <input type="checkbox" name="blood_types[]" value="{{ $type }}" @checked(in_array($type, $chosenTypes, true))> {{ $type }}
            </label>
        @endforeach
    </div>
    <div class="ob-hint">Leave all unticked to show donors the types you are low on right now.</div>
</fieldset>

<div class="mb-3">
    <label class="ob-label" for="driveDonorNotes">Notes for donors <span class="ob-muted fw-normal">(optional)</span></label>
    <textarea id="driveDonorNotes" name="donor_notes" class="ob-input form-control" rows="2" maxlength="1000" placeholder="e.g. Eat a full meal before coming. Parking is behind the hall.">{{ old('donor_notes', $drive?->donor_notes) }}</textarea>
    <div class="ob-hint">Shown under the standard eligibility list on the drive's page.</div>
</div>
