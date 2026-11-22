<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'email_attempted', 'result', 'tab', 'portal', 'device', 'ip', 'new_device', 'created_at'])]
class LoginEvent extends Model
{
    public const SUCCESS = 'success';

    public const FAILED = 'failed';

    public const LOCKED = 'locked';

    public const REMOVED_STAFF = 'removed_staff';

    public const SUSPENDED = 'suspended';

    /** Label and badge colour per result, shared by every sign-in page. */
    public const RESULTS = [
        self::SUCCESS => ['Signed in', 'green'],
        self::FAILED => ['Wrong password', 'amber'],
        self::LOCKED => ['Locked out', 'red'],
        self::REMOVED_STAFF => ['Removed staff', 'grey'],
        self::SUSPENDED => ['Suspended account', 'red'],
    ];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['created_at' => 'datetime', 'new_device' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** True when a successful sign-in used a different tab from the account's own portal. */
    public function wrongTab(): bool
    {
        return $this->result === self::SUCCESS && $this->tab !== null && $this->portal !== null && $this->tab !== $this->portal;
    }
}
