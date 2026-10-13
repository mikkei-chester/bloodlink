<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'requester_id', 'organization_id', 'blood_type_needed', 'units_needed',
    'urgency', 'hospital_location', 'city', 'province', 'notes',
    'status', 'expires_at', 'document_path', 'priority_confirmed', 'confirmed_urgency',
    'dispatched_at', 'dispatched_by',
])]
class BloodRequest extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'priority_confirmed' => 'boolean',
        ];
    }

    /**
     * The user who posted this request.
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    /**
     * The blood bank/organization this request targets — required.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Donors who responded to this request.
     */
    public function responses(): HasMany
    {
        return $this->hasMany(Response::class);
    }

    /**
     * Donations that were logged against this specific request.
     */
    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    /**
     * The priority level to actually use for sorting/queueing —
     * the blood bank's confirmed value if set, otherwise the requester's initial claim.
     */
    public function getEffectiveUrgencyAttribute(): string
    {
        return $this->confirmed_urgency ?? $this->urgency;
    }
}