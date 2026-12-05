<?php

namespace App\Http\Controllers\Organization;

use App\Models\AuditLog;
use App\Rules\PhilippinePlace;
use App\Support\PhilippinePlaces;
use Illuminate\Http\Request;

/**
 * The organization's profile settings.
 */
class SettingsController extends OrganizationController
{
    public function settingsEdit()
    {
        $org = auth()->user()->organization;

        return view('organization.settings', compact('org'));
    }

    public function settingsUpdate(Request $request)
    {
        $org = auth()->user()->organization;
        // The organization's public details are the owner's and managers' to change.
        abort_unless(auth()->user()->canManageOrganization(), 403);

        $data = $request->validate([
            'org_name' => 'required|string|max:255',
            'phone' => 'required|string|max:30',
            'representative' => 'required|string|max:255',
            'position' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'city' => ['required', 'string', 'max:255', new PhilippinePlace],
            'facility_name' => 'nullable|string|max:255',
            'facility_address' => 'nullable|string|max:255',
            'facility_type' => 'nullable|string|max:255',
            'facility_contact' => 'nullable|string|max:255',
            'facility_person' => 'nullable|string|max:255',
        ]);
        $data['city'] = PhilippinePlaces::find($data['city']);

        $org->update($data);

        AuditLog::record('Organization Settings Updated', "{$org->org_name} updated their profile information.");

        return back()->with('success', 'Your organization details have been updated.');
    }
}
