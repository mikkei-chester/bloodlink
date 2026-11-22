<?php

namespace App\Http\Controllers\Organization;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * Donor search for logging donations and intake. Returns name, city and donor card only, never contact details.
 */
class DonorSearchController extends OrganizationController
{
    public function searchDonors(Request $request)
    {
        $query = trim($request->get('q', ''));
        if (strlen($query) < 2) {
            return response()->json([]);
        }

        // A donor is anyone with a donor profile, but first-time donors have none yet
        // (logging their donation creates it), so search every personal account and
        // list the ones that already have a profile first. Only members can donate, so admin and
        // organization accounts are left out. Staff never see a member's email or phone: a member can
        // be found by name, or by their exact email if they give it, and results show only the name,
        // city and donor card (Data Privacy Act: data minimization).
        $donors = User::select('id', 'name', 'city')
            ->where('role', '!=', 'admin')
            ->whereNull('suspended_at')   // a suspended member cannot be logged as a donor
            ->whereDoesntHave('organization')
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('email', $query);
            })
            ->with('donorProfile:user_id,blood_type,verification_status')
            ->withCount('donorProfile')
            ->orderByDesc('donor_profile_count')
            ->orderBy('name')
            ->limit(8)
            ->get();

        // Enrich results with blood type and verification badge
        $enriched = $donors->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'city' => $user->city,
                'blood_type' => $user->donorProfile->blood_type ?? 'Unknown',
                'verification_status' => $user->donorProfile->verification_status ?? 'unverified',
                'display' => $user->name.' ('.($user->donorProfile->blood_type ?? 'Unknown').')'.
                            ($user->donorProfile && $user->donorProfile->verification_status === 'approved' ? ' ✓' : ''),
            ];
        });

        return response()->json($enriched);
    }
}
