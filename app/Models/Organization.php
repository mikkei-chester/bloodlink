<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'org_name', 'org_type', 'verification_status', 'verified_at', 'verified_by', 'rejection_note', 'document_path', 'latitude', 'longitude', 'phone', 'representative', 'position', 'description', 'has_blood_storage', 'facility_name', 'facility_address', 'facility_type', 'facility_contact', 'facility_person', 'city'])]
class Organization extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'has_blood_storage' => 'boolean',
        ];
    }

    /**
     * The organization belongs to the user account that manages it.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The admin who approved/rejected this organization (nullable until acted on).
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * An organization can have many blood requests posted under it.
     */
    public function bloodRequests(): HasMany
    {
        return $this->hasMany(BloodRequest::class);
    }

    /**
     * This organization's blood stock, one row per blood type.
     */
    public function bloodStock(): HasMany
    {
        return $this->hasMany(BloodStock::class);
    }

    /**
     * Individual blood units held by this organization.
     */
    public function bloodUnits(): HasMany
    {
        return $this->hasMany(BloodUnit::class);
    }

    /**
     * Stock intake/outtake movement log for this organization.
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Donation drives this organization has posted.
     */
    public function donationDrives(): HasMany
    {
        return $this->hasMany(DonationDrive::class);
    }

    /**
     * Only orgs that have completed admin verification.
     */
    public function scopeVerified($query)
    {
        return $query->where('verification_status', 'approved');
    }
}