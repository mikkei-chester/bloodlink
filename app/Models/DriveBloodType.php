<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One blood type a donation drive is asking for (set by the organizer).
 */
#[Fillable(['drive_id', 'blood_type'])]
class DriveBloodType extends Model
{
    public $timestamps = false;

    public function drive(): BelongsTo
    {
        return $this->belongsTo(DonationDrive::class, 'drive_id');
    }
}
