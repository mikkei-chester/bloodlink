<?php

namespace App\Support;

use App\Models\BloodRequest;
use App\Models\Organization;
use App\Models\StockAlert;

/**
 * Other verified blood banks and hospitals that have a blood type in stock, nearest first, for a
 * request its own blood bank cannot fill yet. Distance is measured from the blood bank the request
 * went to (both locations are on record), so no one's personal location is used.
 */
class NearbyFacilities
{
    /**
     * @return array<int, array{id: int, name: string, city: ?string, address: ?string, phone: ?string, bags: int, km: ?float, distance: ?string, drive: ?string, directions: ?string}>
     */
    public static function withStockFor(BloodRequest $request, int $limit = 3): array
    {
        return $request->organization
            ? self::nearest($request->organization, $request->blood_type_needed, $limit)
            : [];
    }

    /**
     * Other verified facilities with the blood type in stock, nearest to $origin first. With
     * $onlyWithoutAlert, a facility that has its own open stock alert for the type is left out, so a
     * blood bank that is short itself is never suggested (used next to stock alerts on the admin dashboard).
     *
     * @return array<int, array{id: int, name: string, city: ?string, address: ?string, phone: ?string, bags: int, km: ?float, distance: ?string, drive: ?string, directions: ?string}>
     */
    public static function nearest(Organization $origin, string $bloodType, int $limit = 3, bool $onlyWithoutAlert = false): array
    {
        return Organization::verified()
            ->where('id', '!=', $origin->id)
            ->whereHas('bloodStock', fn ($q) => $q->where('blood_type', $bloodType)->where('units_available', '>', 0))
            ->when($onlyWithoutAlert, fn ($q) => $q->whereNotIn('id', StockAlert::open()->where('blood_type', $bloodType)->select('organization_id')))
            ->with(['bloodStock' => fn ($q) => $q->where('blood_type', $bloodType)])
            ->get()
            ->map(function (Organization $org) use ($origin) {
                $km = ($origin->latitude !== null && $origin->longitude !== null && $org->latitude !== null && $org->longitude !== null)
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
                    'directions' => $org->latitude !== null && $org->longitude !== null
                        ? MapLinks::directions((float) $org->latitude, (float) $org->longitude)
                        : null,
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
     * Estimated driving minutes for a straight-line distance, the same estimate the maps show
     * (config/blood.php travel_estimate): city speed for the first stretch of road, open-road speed after
     * it. Null past `max_km`, where a time would mislead (the trip may cross the sea).
     */
    public static function driveMinutes(float $km): ?int
    {
        $t = config('blood.travel_estimate');

        if ($km > ($t['max_km'] ?? INF)) {
            return null;
        }

        $road = $km * $t['road_factor'];
        $city = min($road, $t['city_km'] ?? INF);
        $open = $road - $city;

        return (int) round($city / $t['speed_kmh'] * 60 + $open / ($t['open_road_speed_kmh'] ?? $t['speed_kmh']) * 60);
    }

    /**
     * The estimate as words ("12 min", "1 h 35 min"), or null when the place is too far for one.
     */
    public static function driveTime(float $km): ?string
    {
        $mins = self::driveMinutes($km);

        if ($mins === null) {
            return null;
        }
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
