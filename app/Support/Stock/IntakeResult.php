<?php

namespace App\Support\Stock;

use App\Models\Donation;

/**
 * What came of recording bags into stock (see RecordIntake). Callers turn it into a message.
 */
final class IntakeResult
{
    public const RECORDED = 'recorded';

    /** The bags would already be past their expiry date. */
    public const ALREADY_EXPIRED = 'already_expired';

    /** A registered donor was named but the account is not a member (admin and organization accounts never give). */
    public const NOT_A_MEMBER = 'not_a_member';

    /** A registered member gives one bag per donation; more bags at once go in as a walk-in or transfer. */
    public const ONE_BAG_ONLY = 'one_bag_only';

    /**
     * @param  string  $outcome  One of the constants above.
     * @param  list<string>  $numbers  The new bags' unit numbers (RECORDED only).
     * @param  Donation|null  $donation  The donation recorded for a registered member (RECORDED only).
     */
    public function __construct(
        public readonly string $outcome,
        public readonly array $numbers = [],
        public readonly ?Donation $donation = null,
    ) {}

    public function recorded(): bool
    {
        return $this->outcome === self::RECORDED;
    }
}
