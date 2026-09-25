<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// #[Fillable(['organization_id', 'blood_type', 'units_available'])]
class BloodStock extends Model
{

    protected $table = 'blood_stock';

    #[Fillable(['organization_id', 'blood_type', 'units_available'])]

    /**
     * The organization this stock belongs to.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Whether this blood type currently has any stock at all.
     */
    public function getHasStockAttribute(): bool
    {
        return $this->units_available > 0;
    }
}