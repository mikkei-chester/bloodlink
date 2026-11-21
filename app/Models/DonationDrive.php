<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['organization_id', 'title', 'description', 'donor_notes', 'latitude', 'longitude', 'city', 'address', 'contact_name', 'contact_phone', 'date', 'start_time', 'end_time', 'status', 'max_signups', 'donors_announced_at'])]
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
            'donors_announced_at' => 'datetime',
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
     * Sign-ups for this drive, including cancelled ones.
     */
    public function signups(): HasMany
    {
        return $this->hasMany(DriveSignup::class, 'drive_id');
    }

    /**
     * Sign-ups that have not been cancelled.
     */
    public function activeSignups(): HasMany
    {
        return $this->signups()->where('status', 'signed_up');
    }

    /**
     * The blood types the organizer says this drive is asking for (may be none).
     */
    public function bloodTypes(): HasMany
    {
        return $this->hasMany(DriveBloodType::class, 'drive_id');
    }

    /**
     * Replace the drive's target blood types with the given ones.
     *
     * @param  array<int, string>  $types
     */
    public function setBloodTypes(array $types): void
    {
        $this->bloodTypes()->delete();
        foreach (array_unique($types) as $type) {
            $this->bloodTypes()->create(['blood_type' => $type]);
        }
        $this->unsetRelation('bloodTypes');
    }

    /**
     * The moment the drive starts, in the display timezone. A drive with no start time
     * starts at the beginning of its day.
     */
    public function startsAt(): Carbon
    {
        return Carbon::parse(
            $this->date->toDateString().' '.($this->start_time ?: '00:00:00'),
            config('app.display_timezone')
        );
    }

    /**
     * Sign-up is open until the drive starts, unless it was cancelled or completed.
     */
    public function signupsOpen(): bool
    {
        return in_array($this->status, ['upcoming', 'ongoing'], true) && now()->lt($this->startsAt());
    }

    /**
     * Start and end time as "8:00 AM – 5:00 PM", for display.
     */
    public function timeRange(): string
    {
        if (! $this->start_time) {
            return 'Time not specified';
        }

        $start = Carbon::parse($this->start_time)->format('g:i A');

        return $this->end_time
            ? $start.' – '.Carbon::parse($this->end_time)->format('g:i A')
            : 'From '.$start;
    }

    /**
     * Only drives happening today or later.
     */
    public function scopeUpcoming($query)
    {
        return $query->whereDate('date', '>=', now()->localDate()->toDateString());
    }
}
