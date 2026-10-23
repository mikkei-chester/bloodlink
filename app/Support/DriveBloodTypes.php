<?php

namespace App\Support;

use App\Models\DonationDrive;

/**
 * The blood types a donation drive is asking for, as shown to members.
 *
 * The organizer's own choice comes first. Without one, it is the types that are out of stock,
 * critical or low at the organization (StockStatus, the same thresholds as the stock alerts). When
 * every type or no type needs attention, the drive welcomes all types.
 */
class DriveBloodTypes
{
    public const ALL = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    /**
     * Expects the drive's bloodTypes and organization.bloodStock relations to be loaded.
     *
     * @return array{types: array<int, string>, source: 'organizer'|'stock'|'all'}
     */
    public static function neededFor(DonationDrive $drive): array
    {
        $chosen = $drive->bloodTypes->pluck('blood_type')->all();
        if ($chosen !== []) {
            return ['types' => array_values(array_intersect(self::ALL, $chosen)), 'source' => 'organizer'];
        }

        $org = $drive->organization;
        if ($org) {
            $units = collect(self::ALL)->mapWithKeys(fn ($type) => [
                $type => (int) ($org->bloodStock->firstWhere('blood_type', $type)->units_available ?? 0),
            ]);
            $short = StockStatus::forUnits($units, $org)
                ->filter(fn ($s) => StockStatus::needsAttention($s['status']))
                ->keys()
                ->all();

            if ($short !== [] && count($short) < count(self::ALL)) {
                return ['types' => $short, 'source' => 'stock'];
            }
        }

        return ['types' => [], 'source' => 'all'];
    }
}
