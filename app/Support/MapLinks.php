<?php

namespace App\Support;

/**
 * Links that open a place in Google Maps, in a new tab, from coordinates already shown on our own map.
 *
 * These are Google "Maps URLs" (developers.google.com/maps/documentation/urls): no API key, no billing account,
 * no Google script on our pages. Nothing reaches Google unless the person clicks, and then only the coordinates.
 * An embedded Street View viewer was rejected: it needs a billed API key and loads Google's script for every visitor.
 */
class MapLinks
{
    /**
     * The links for a point, or null when there is no real point to show (never for a made-up default).
     *
     * @return array{street_view: string, directions: string}|null
     */
    public static function for(?float $lat, ?float $lng): ?array
    {
        if ($lat === null || $lng === null) {
            return null;
        }

        $point = self::point($lat, $lng);

        return [
            // Google opens the street-level photo taken closest to the point, where it has any.
            'street_view' => 'https://www.google.com/maps/@?'.http_build_query(['api' => 1, 'map_action' => 'pano', 'viewpoint' => $point]),
            // The route there. No origin on purpose: Google starts from the device's own location, which it
            // asks the person for, so where they are never passes through BloodLink.
            'directions' => self::directions($lat, $lng),
        ];
    }

    public static function directions(float $lat, float $lng): string
    {
        return 'https://www.google.com/maps/dir/?'.http_build_query(['api' => 1, 'destination' => self::point($lat, $lng)]);
    }

    private static function point(float $lat, float $lng): string
    {
        return round($lat, 7).','.round($lng, 7);
    }
}
