<?php

namespace App\Models;

use App\Support\RequestStatuses;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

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

    /** Still waiting for bags. */
    public function isOpen(): bool
    {
        return in_array($this->status, RequestStatuses::OPEN, true);
    }

    /**
     * The same member's other requests for the same blood type that are still open, at any blood bank.
     * Often one need sent to several places, though it can also be a second patient.
     */
    public function otherOpenForSameNeed(): Builder
    {
        return $this->sameNeed()->whereIn('status', RequestStatuses::OPEN);
    }

    /**
     * When this open request's requester last received the same blood type on another request, if that
     * happened after this one was posted. A release before it was posted is an earlier need.
     */
    public function receivedElsewhereAt(): ?Carbon
    {
        if (! $this->isOpen()) {
            return null;
        }

        return $this->sameNeed()
            ->where('status', 'fulfilled')
            ->where('dispatched_at', '>=', $this->created_at)
            ->latest('dispatched_at')
            ->first()?->dispatched_at;
    }

    private function sameNeed(): Builder
    {
        return static::query()
            ->whereKeyNot($this->id)
            ->where('blood_type_needed', $this->blood_type_needed)
            // A deleted account leaves requester_id empty: those requests are not one person's.
            ->when(
                $this->requester_id,
                fn (Builder $q) => $q->where('requester_id', $this->requester_id),
                fn (Builder $q) => $q->whereRaw('1 = 0'),
            );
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
