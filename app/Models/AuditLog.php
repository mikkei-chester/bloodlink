<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['admin_id', 'by_system', 'action', 'description'])]
class AuditLog extends Model
{
    /**
     * Entries written while a simulation runs carry its id, so removing the simulated world can remove
     * exactly its entries and no others (even the ones the scheduled commands write as "System").
     */
    protected static function booted(): void
    {
        static::creating(function (AuditLog $log) {
            if (SimulationRun::activeId() !== null) {
                $log->simulation_run_id = SimulationRun::activeId();
            }
        });
    }

    protected function casts(): array
    {
        return ['by_system' => 'boolean'];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /**
     * Quick helper to record an action from anywhere in the app. With nobody signed in (scheduled
     * jobs, the queue, the command line) the entry is marked as made by the system.
     */
    public static function record(string $action, string $description): void
    {
        static::create([
            'admin_id' => auth()->id(),
            'by_system' => auth()->guest(),
            'action' => $action,
            'description' => $description,
        ]);
    }

    /**
     * Record something BloodLink did by itself, such as opening a stock alert, even when it happens
     * while someone is signed in (for example a check that runs straight after their stock change).
     */
    public static function system(string $action, string $description): void
    {
        static::create([
            'admin_id' => null,
            'by_system' => true,
            'action' => $action,
            'description' => $description,
        ]);
    }

    /** Who to show as the author of this entry. */
    public function actorName(): string
    {
        return $this->by_system ? 'System' : ($this->admin->name ?? 'Deleted account');
    }
}
