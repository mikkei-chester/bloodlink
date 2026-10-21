<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One blood type at one organization falling to low, critical or out of stock, until it is back to
 * normal (resolved_at). Opened and resolved by App\Support\StockAlerts, never by hand.
 */
#[Fillable(['organization_id', 'blood_type', 'status', 'units_on_hand', 'days_of_supply', 'resolved_at'])]
class StockAlert extends Model
{
    /** Worst last, so a higher number is a worse status. */
    public const SEVERITY = ['low' => 1, 'critical' => 2, 'out_of_stock' => 3];

    protected function casts(): array
    {
        return [
            'days_of_supply' => 'float',
            'resolved_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('resolved_at');
    }
}
