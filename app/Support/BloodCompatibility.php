<?php

namespace App\Support;

class BloodCompatibility
{
    /**
     * Who each blood type can give red cells to. O- gives to everyone; AB+ only to AB+.
     * The blood bank still screens every donor; this only stops offers that cannot be used.
     */
    private const CAN_GIVE_TO = [
        'O-' => ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+'],
        'O+' => ['O+', 'A+', 'B+', 'AB+'],
        'A-' => ['A-', 'A+', 'AB-', 'AB+'],
        'A+' => ['A+', 'AB+'],
        'B-' => ['B-', 'B+', 'AB-', 'AB+'],
        'B+' => ['B+', 'AB+'],
        'AB-' => ['AB-', 'AB+'],
        'AB+' => ['AB+'],
    ];

    /**
     * The blood types a donor of the given type can give to. Empty for an unknown type.
     *
     * @return array<int, string>
     */
    public static function recipientsOf(?string $donorType): array
    {
        return self::CAN_GIVE_TO[$donorType] ?? [];
    }

    /**
     * Whether a donor of one type can give to a patient who needs another.
     */
    public static function canGive(?string $donorType, ?string $neededType): bool
    {
        return in_array($neededType, self::recipientsOf($donorType), true);
    }

    /**
     * The donor types that can give to a patient who needs the given type.
     *
     * @return array<int, string>
     */
    public static function donorsFor(?string $neededType): array
    {
        return array_keys(array_filter(self::CAN_GIVE_TO, fn ($recipients) => in_array($neededType, $recipients, true)));
    }
}
