<?php

namespace App\Support\Stock;

use App\Models\DriveDonation;

/**
 * What came of logging one donation at a drive (see LogDriveDonation). Callers turn it into a message.
 */
final class DriveDonationResult
{
    public const LOGGED = 'logged';

    public const DRIVE_CANCELLED = 'drive_cancelled';

    /** A donor was named but the account is not a member (admin and organization accounts never give). */
    public const NOT_A_MEMBER = 'not_a_member';

    /**
     * @param  string  $outcome  One of the constants above.
     * @param  DriveDonation|null  $donation  The row written (LOGGED only).
     */
    public function __construct(
        public readonly string $outcome,
        public readonly ?DriveDonation $donation = null,
    ) {}

    public function logged(): bool
    {
        return $this->outcome === self::LOGGED;
    }
}
