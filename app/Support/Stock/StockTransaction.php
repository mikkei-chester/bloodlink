<?php

namespace App\Support\Stock;

use App\Models\Organization;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Every change to an organization's stock runs through here, so its changes happen one at a time.
 *
 * The organization's row is locked first, before any request, bag or counter. Without one shared first
 * lock, two actions at the same moment took the bag and counter locks in opposite orders and the database
 * cancelled one of them (a deadlock), which staff saw as an error. Keep it first: a new stock change that
 * locks anything else before this brings the deadlock back.
 *
 * The work is run again a few times if the database still cancels it, so it must only touch the database
 * (notifications written or queued inside are rolled back with it) and read what it changes inside.
 */
final class StockTransaction
{
    private const ATTEMPTS = 3;

    /**
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    public static function run(int $organizationId, Closure $work): mixed
    {
        return DB::transaction(function () use ($organizationId, $work) {
            Organization::whereKey($organizationId)->lockForUpdate()->value('id');

            return $work();
        }, self::ATTEMPTS);
    }
}
