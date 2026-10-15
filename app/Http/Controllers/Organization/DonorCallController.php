<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\BloodStock;
use App\Support\DonorAlerts;
use App\Support\StockStatus;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * "Call donors" on the stock page: tell matching donors in the organization's city that a blood type
 * it is short of is needed. Allowed only while the type is out, critical or low, and once per cooldown.
 */
class DonorCallController extends Controller
{
    private const BLOOD_TYPES = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    public function store(Request $request)
    {
        $org = auth()->user()->organization;

        $data = $request->validate([
            'blood_type' => ['required', Rule::in(self::BLOOD_TYPES)],
        ]);
        $type = $data['blood_type'];

        $onHand = (int) BloodStock::where('organization_id', $org->id)->where('blood_type', $type)->value('units_available');
        $status = StockStatus::forUnits(collect([$type => $onHand]), $org)[$type];

        if (! StockStatus::needsAttention($status['status'])) {
            return back()->with('error', "{$type} stock is {$status['label']}, so donors were not called.");
        }

        if ($last = DonorAlerts::lastCallWithinCooldown($org, $type)) {
            return back()->with('error', "Donors for {$type} were already called {$last->created_at->diffForHumans()}. You can call again "
                .$last->created_at->addHours((int) config('blood.donor_alerts.call_cooldown_hours'))->diffForHumans().'.');
        }

        if (! $org->city) {
            return back()->with('error', 'Add your city under Settings first, so donors near you can be found.');
        }

        $told = DonorAlerts::call($org, $type, auth()->user());

        return back()->with($told > 0 ? 'success' : 'error', $told > 0
            ? "Told {$told} donor".($told === 1 ? '' : 's')." with {$type} blood in {$org->city} that you need them."
            : "No donors with {$type} blood in {$org->city} can give right now. The call was still recorded.");
    }
}
