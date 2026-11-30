<?php

namespace App\Support;

use App\Models\BloodRequest;
use Illuminate\Support\Facades\DB;

/**
 * Closes a blood request without releasing bags (expired or cancelled). The request is locked and read
 * again first, so a close that overlaps a dispatch (or another close) never overwrites its result.
 * The caller notifies and writes the audit entry only when this returns true.
 */
class CloseBloodRequest
{
    public static function handle(BloodRequest $request, string $status): bool
    {
        return DB::transaction(function () use ($request, $status) {
            $current = BloodRequest::whereKey($request->id)->lockForUpdate()->first();

            if (! $current?->isOpen()) {
                return false;
            }

            $current->update(['status' => $status]);
            $request->setRawAttributes($current->getAttributes(), true);

            return true;
        });
    }
}
