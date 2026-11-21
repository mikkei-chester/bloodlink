<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A run of `bloodlink:simulate` (see App\Support\Simulation\Simulator). While one is running its id is
 * held in $activeId so AuditLog can mark every entry written during the run, including the ones the
 * scheduled commands write with nobody signed in.
 */
#[Fillable(['seed', 'days', 'starts_on', 'ends_on', 'status', 'summary'])]
class SimulationRun extends Model
{
    /** The run in progress in this process, or null. */
    private static ?int $activeId = null;

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'summary' => 'array',
        ];
    }

    public static function activeId(): ?int
    {
        return self::$activeId;
    }

    public static function setActive(?int $id): void
    {
        self::$activeId = $id;
    }

    /** The simulated accounts of this run: the organization's owner, its members and requesters. */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
