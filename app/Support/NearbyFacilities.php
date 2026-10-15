<?php

namespace App\Support;

use App\Models\BloodRequest;
use App\Models\Organization;

/**
 * Other verified blood banks and hospitals that have a blood type in stock, nearest first, for a
 * request its own blood bank cannot fill yet. Distance is measured from the blood bank the request
 * went to (both locations are on record), so no one's personal location is used.
 */
class NearbyFacilities
{
    /**
     * @return array<int, array{id: int, name: string, city: ?string, address: ?string, phone: ?string, bags: int, km: ?float, distance: ?string, drive: ?string}>
     */
    public static function withStockFor(BloodRequest $request, int $limit = 3): array
    {
        $origin = $request->organization;

        return Organization::verified()
            ->where('id', '!=', $request->organization_id)
            ->whereHas('bloodStock', fn ($q) => $q->where('blood_type', $request->blood_type_needed)->where('units_available', '>', 0))
            ->with(['bloodStock' => fn ($q) => $q->where('blood_type', $request->blood_type_needed)])
            ->get()
            ->map(function (Organization $org) use ($origin) {
                $km = ($origin?->latitude !== null && $origin?->longitude !== null && $org->latitude !== null && $org->longitude !== null)
                    ? self::haversineKm((float) $origin->latitude, (float) $origin->longitude, (float) $org->latitude, (float) $org->longitude)
                    : null;

                return [
                    'id' => $org->id,
                    'name' => $org->org_name,
                    'city' => $org->city,
                    'address' => $org->facility_address,
                    'phone' => $org->phone,
                    'bags' => (int) $org->bloodStock->sum('units_available'),
                    'km' => $km !== null ? round($km, 1) : null,
                    'distance' => $km !== null ? self::formatKm($km) : null,
                    'drive' => $km !== null ? self::driveTime($km) : null,
                ];
            })
            ->sortBy(fn ($f) => $f['km'] ?? PHP_FLOAT_MAX)
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * Great-circle ("as the crow flies") distance in kilometres.
     */
    public static function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * 6371 * asin(sqrt($a));
    }

    /**
     * Estimated driving time, the same estimate the maps show (config/blood.php travel_estimate).
     */
    public static function driveTime(float $km): string
    {
        $t = config('blood.travel_estimate');
        $mins = (int) round($km * $t['road_factor'] / $t['speed_kmh'] * 60);

        if ($mins < 2) {
            return 'under 2 min';
        }
        if ($mins < 60) {
            return "{$mins} min";
        }

        $total = (int) (round($mins / 5) * 5);
        $h = intdiv($total, 60);
        $m = $total % 60;

        return $m ? "{$h} h {$m} min" : "{$h} h";
    }

    private static function formatKm(float $km): string
    {
        return $km < 10 ? number_format($km, 1).' km' : number_format(round($km)).' km';
    }
}
