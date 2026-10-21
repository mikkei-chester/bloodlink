<?php

namespace App\Jobs;

use App\Models\Organization;
use App\Support\StockAlerts;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Checks one blood type at one organization after its stock changed, so the page that changed it
 * never waits for alerts. Queued after the stock change commits (see BloodStock::booted()).
 */
class CheckStockLevel implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $organizationId, public string $bloodType) {}

    public function handle(): void
    {
        if ($org = Organization::find($this->organizationId)) {
            StockAlerts::check($org, $this->bloodType);
        }
    }
}
