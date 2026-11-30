<?php

namespace App\Support\Stock;

use App\Models\BloodRequest;

/**
 * What came of an attempt to dispatch bags to a blood request (see DispatchBloodRequest).
 * Callers turn it into a message; nothing here knows about HTTP.
 */
final class DispatchResult
{
    public const FULFILLED = 'fulfilled';

    public const AWAITING_STOCK = 'awaiting_stock';

    public const PRIORITY_NOT_CONFIRMED = 'priority_not_confirmed';

    public const ALREADY_FULFILLED = 'already_fulfilled';

    public const EXPIRED = 'expired';

    public const CANCELLED = 'cancelled';

    /**
     * @param  string  $outcome  One of the constants above.
     * @param  BloodRequest  $request  The request as read under the lock, after any change made to it.
     * @param  int  $available  Bags that could have been issued; only meaningful for AWAITING_STOCK.
     */
    public function __construct(
        public readonly string $outcome,
        public readonly BloodRequest $request,
        public readonly int $available = 0,
    ) {}

    public function fulfilled(): bool
    {
        return $this->outcome === self::FULFILLED;
    }
}
