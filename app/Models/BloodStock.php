<?php

namespace App\Models;

use App\Jobs\CheckStockLevel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['organization_id', 'blood_type', 'units_available'])]
class BloodStock extends Model
{
    protected $table = 'blood_stock';

    /**
     * Every stock change (intake, donations, dispatch, discards, expiry) goes through this counter, so
     * this is the one place the low-stock check is triggered. It is queued after the change commits.
     */
    protected static function booted(): void
    {
        static::updated(function (BloodStock $stock) {
            if ($stock->wasChanged('units_available')) {
                CheckStockLevel::dispatch($stock->organization_id, $stock->blood_type)->afterCommit();
            }
        });
    }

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
