<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One person working for an organization under their own login. The owner (organizations.user_id) is not
 * a row here. A removed person keeps their row (removed_at) so the audit log still shows their name.
 */
#[Fillable(['organization_id', 'user_id', 'role', 'added_by', 'removed_at'])]
class OrganizationStaff extends Model
{
    protected $table = 'organization_staff';

    public const ROLES = ['manager' => 'Manager', 'staff' => 'Staff'];

    protected function casts(): array
    {
        return ['removed_at' => 'datetime'];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    public function isActive(): bool
    {
        return $this->removed_at === null;
    }
}
