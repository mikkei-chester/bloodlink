<?php

namespace App\View\Components\Composers;

use App\Models\BloodRequest;
use App\Models\BloodStock;
use App\Support\StockStatus;
use Illuminate\View\View;

class OrgSidebarComposer
{
    public function compose(View $view)
    {
        $org = auth()->check() ? auth()->user()->organization : null;
        $bloodTypes = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

        $stock = $org
            ? BloodStock::where('organization_id', $org->id)
                ->whereIn('blood_type', $bloodTypes)
                ->pluck('units_available', 'blood_type')
            : collect();

        $view->with([
            'unreadNotificationCount' => auth()->user()?->unreadNotifications()->count() ?? 0,
            'pendingRequestCount' => $org
                ? BloodRequest::where('organization_id', $org->id)
                    ->where('status', 'open')
                    ->where('priority_confirmed', false)
                    ->count()
                : 0,
            // Blood types that are out of stock, critical or low by days of supply.
            'lowStockCount' => $org
                ? StockStatus::forUnits(collect($bloodTypes)->mapWithKeys(fn ($t) => [$t => (int) ($stock[$t] ?? 0)]), $org)
                    ->filter(fn ($s) => StockStatus::needsAttention($s['status']))
                    ->count()
                : 0,
        ]);
    }
}
