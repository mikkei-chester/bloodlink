<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;



#[Fillable(['admin_id', 'action', 'description'])]
class AuditLog extends Model
{
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /**
     * Quick helper to record an action from anywhere in the app.
     */
    public static function record(string $action, string $description): void
    {
        static::create([
            'admin_id' => auth()->id(),
            'action' => $action,
            'description' => $description,
        ]);
    }
}