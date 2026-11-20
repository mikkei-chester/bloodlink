<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['drive_id', 'user_id', 'status', 'reminded_at', 'day_of_reminded_at'])]
class DriveSignup extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reminded_at' => 'datetime',
            'day_of_reminded_at' => 'datetime',
        ];
    }

    /**
     * The drive the member signed up for.
     */
    public function drive(): BelongsTo
    {
        return $this->belongsTo(DonationDrive::class, 'drive_id');
    }

    /**
     * The member who signed up.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
