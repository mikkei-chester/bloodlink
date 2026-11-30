<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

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
            'suspended_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'has_blood_storage' => 'boolean',
        ];
    }

    /**
     * An administrator suspended this organization (status `suspended`). It was approved before, and
     * reinstating returns it to approved; nothing it owns is deleted in between.
     */
    public function isSuspended(): bool
    {
        return $this->verification_status === 'suspended';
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
    /**
     * Whether anything hangs off this organization that must outlive its owner's account: bags and their
     * history, requests, drives, donations, staff or imported totals.
     */
    public function hasRecords(): bool
    {
        $records = [BloodUnit::class, StockMovement::class, BloodRequest::class, DonationDrive::class,
            Donation::class, OrganizationStaff::class, DemandHistoryImport::class];

        foreach ($records as $model) {
            if ($model::where('organization_id', $this->id)->exists()) {
                return true;
            }
        }

        return false;
    }

    /** Everyone added to this organization's staff, including removed people (see removed_at). */
    public function staff(): HasMany
    {
        return $this->hasMany(OrganizationStaff::class);
    }

    /**
     * The people who work here now: the owner and active staff. Messages for "the organization's staff"
     * (stock alerts, expiring bags) go to all of them.
     *
     * @return Collection<int, User>
     */
    public function teamUsers(): Collection
    {
        $staff = User::whereIn('id', $this->staff()->whereNull('removed_at')->pluck('user_id'))->get();

        return collect([$this->user])->filter()->concat($staff)->unique('id')->values();
    }

    /**
     * Every account that has ever acted for this organization, removed staff included, so the activity
     * log keeps their past actions.
     *
     * @return array<int, int>
     */
    public function teamUserIds(): array
    {
        return collect([$this->user_id])->concat($this->staff()->pluck('user_id'))->filter()->unique()->values()->all();
    }

    public function scopeVerified($query)
    {
        return $query->where('verification_status', 'approved');
    }

    /**
     * Organizations a member may send a blood request to: verified ones that keep blood. That is a blood
     * bank, one that said it stores blood, or one that has recorded stock before (settings cannot change
     * the storage answer, and a blood bank that has run out must still be asked).
     */
    public function scopeTakesRequests($query)
    {
        return $query->verified()->where(fn ($q) => $q
            ->where('org_type', 'blood_bank')
            ->orWhere('has_blood_storage', true)
            ->orWhereHas('bloodStock'));
    }
}
