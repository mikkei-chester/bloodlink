<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['organization_id', 'blood_type', 'type', 'change', 'user_id', 'reference'])]
class StockMovement extends Model
{
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Blade currently reads $mv->reason — map type for display.
     */
    public function getReasonAttribute(): string
    {
        return $this->type;
    }
}
