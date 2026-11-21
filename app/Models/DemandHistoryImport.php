<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bags requested in one month for one blood type, loaded from an organization's own records
 * (see App\Console\Commands\ImportDemandCommand). Read only by App\Support\DemandForecast.
 */
#[Fillable(['organization_id', 'month', 'blood_type', 'bags', 'source'])]
class DemandHistoryImport extends Model
{
    protected function casts(): array
    {
        return ['month' => 'date'];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
