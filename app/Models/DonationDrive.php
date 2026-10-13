<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['organization_id', 'title', 'description', 'latitude', 'longitude', 'city', 'date', 'start_time', 'end_time', 'status'])]
class DonationDrive extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    /**
     * The organization hosting this drive.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Donation records logged at this drive.
     */
    public function driveDonations(): HasMany
    {
        return $this->hasMany(DriveDonation::class, 'drive_id');
    }

    /**
     * Start and end time as "8:00 AM – 5:00 PM", for display.
     */
    public function timeRange(): string
    {
        if (! $this->start_time) {
            return 'Time not specified';
        }

        $start = \Carbon\Carbon::parse($this->start_time)->format('g:i A');

        return $this->end_time
            ? $start . ' – ' . \Carbon\Carbon::parse($this->end_time)->format('g:i A')
            : 'From ' . $start;
    }

    /**
     * Only drives happening today or later.
     */
    public function scopeUpcoming($query)
    {
        return $query->whereDate('date', '>=', now()->localDate()->toDateString());
    }
}