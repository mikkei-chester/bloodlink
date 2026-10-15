<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['unit_number', 'organization_id', 'blood_type', 'volume_ml', 'source', 'donor_id', 'drive_donation_id', 'donation_id', 'dispatched_request_id', 'expires_at', 'status'])]
class BloodUnit extends Model
{
    /**
     * Every bag gets its number when it is recorded, whichever screen records it.
     */
    protected static function booted(): void
    {
        static::creating(function (BloodUnit $unit) {
            $unit->unit_number ??= static::nextNumber($unit->organization_id);
        });
    }

    /**
     * The next bag number for an organization this year: BL-{organization}-{year}-{sequence}.
     */
    public static function nextNumber(int $organizationId): string
    {
        $prefix = sprintf('BL-%d-%s-', $organizationId, now()->toDisplay()->format('Y'));

        // Hold the organization's row so two bags recorded at the same moment cannot take the same number.
        Organization::whereKey($organizationId)->lockForUpdate()->value('id');

        $last = static::where('unit_number', 'like', $prefix.'%')->orderByDesc('unit_number')->value('unit_number');
        $sequence = $last ? (int) substr($last, strlen($prefix)) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
    }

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
