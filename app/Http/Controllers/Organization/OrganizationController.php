<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Support\StockStatus;

/**
 * Shared by the organization portal controllers: the blood types and the stock status for each.
 */
abstract class OrganizationController extends Controller
{
    protected $bloodTypes = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    /**
     * Units on hand and their status (days of supply) for every blood type.
     */
    protected function stockStatus($stock, $org)
    {
        $units = collect($this->bloodTypes)->mapWithKeys(fn ($t) => [$t => (int) ($stock[$t]->units_available ?? 0)]);

        return StockStatus::forUnits($units, $org);
    }
}
