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
    'dispatched_at', 'dispatched_by', 'donors_alerted_at', 'closing_warned_at',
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
            'donors_alerted_at' => 'datetime',
            'closing_warned_at' => 'datetime',
            'dispatched_at' => 'datetime',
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
     * The priority the blood bank set when it reviewed the request, or null until it has.
     * Requesters no longer choose an urgency; the old `urgency` column is kept only for past requests.
     */
    public function getEffectiveUrgencyAttribute(): ?string
    {
        return $this->priority_confirmed ? $this->confirmed_urgency : null;
    }

    /**
     * A starting point for the blood bank's review, from how soon the blood is needed and how much.
     * Staff always choose the priority themselves.
     */
    public function suggestedPriority(): string
    {
        $daysLeft = $this->expires_at
            ? (int) floor(now()->localDate()->diffInDays($this->expires_at->copy()->startOfDay(), false))
            : null;
        $units = (int) $this->units_needed;

        return match (true) {
            ($daysLeft !== null && $daysLeft <= 2) || $units >= 5 => 'critical',
            ($daysLeft !== null && $daysLeft <= 7) || $units >= 3 => 'medium',
            default => 'low',
        };
    }
}
