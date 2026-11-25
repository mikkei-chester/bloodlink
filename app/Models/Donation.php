<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['donor_id', 'blood_request_id', 'organization_id', 'blood_type', 'units', 'donation_date', 'location'])]
class Donation extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'donation_date' => 'date',
        ];
    }

    /**
     * The donor who made this donation.
     */
    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    /**
     * The blood request this donation fulfilled (nullable — independent donations have none).
     */
    public function bloodRequest(): BelongsTo
    {
        return $this->belongsTo(BloodRequest::class);
    }

    /**
     * The organization that took the donation. Set for donations recorded through Record intake and
     * for request donations since 2026-11-20; older request donations reach it through the request.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * The organization that took the donation, whichever way it was recorded.
     */
    public function takenBy(): ?Organization
    {
        return $this->organization ?? $this->bloodRequest?->organization;
    }
}
