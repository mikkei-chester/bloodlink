<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['organization_id', 'blood_type', 'type', 'change', 'user_id', 'blood_request_id', 'drive_id', 'reference'])]
class StockMovement extends Model
{
    /** What staff read for each movement type (the CSV export keeps the codes). */
    public const LABELS = [
        'INTAKE' => 'Received',
        'DISPATCH' => 'Issued',
        'DISCARD' => 'Discarded',
        'ADJUST' => 'Corrected',
    ];

    public function getLabelAttribute(): string
    {
        return self::LABELS[$this->type] ?? ucfirst(strtolower($this->type));
    }

    /** One line on where the bags came from or went: the request, the drive, or what staff typed. */
    public function getContextAttribute(): ?string
    {
        if ($this->blood_request_id) {
            return 'Request #'.$this->blood_request_id;
        }
        if ($this->drive_id) {
            return $this->drive?->title ? 'Drive: '.$this->drive->title : 'A donation drive';
        }

        return $this->reference ?: null;
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function bloodRequest(): BelongsTo
    {
        return $this->belongsTo(BloodRequest::class);
    }

    public function drive(): BelongsTo
    {
        return $this->belongsTo(DonationDrive::class, 'drive_id');
    }

    /**
     * Blade currently reads $mv->reason — map type for display.
     */
    public function getReasonAttribute(): string
    {
        return $this->type;
    }
}
