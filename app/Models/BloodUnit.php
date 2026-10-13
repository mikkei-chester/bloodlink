<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['organization_id', 'blood_type', 'source', 'donor_id', 'drive_donation_id', 'donation_id', 'dispatched_request_id', 'expires_at', 'status'])]
class BloodUnit extends Model
{
    protected function casts(): array
    {
        return [
            'expires_at' => 'date',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    /**
     * The drive donation this unit came from, if it was collected at a drive.
     */
    public function driveDonation(): BelongsTo
    {
        return $this->belongsTo(DriveDonation::class);
    }

    /**
     * The request donation this unit came from, if it was given for a blood request.
     */
    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    /**
     * The blood request this unit was issued to, once dispatched.
     */
    public function dispatchedRequest(): BelongsTo
    {
        return $this->belongsTo(BloodRequest::class, 'dispatched_request_id');
    }
}
