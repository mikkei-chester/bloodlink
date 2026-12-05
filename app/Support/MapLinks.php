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
     * Both links for a point, or null when there is no real point to show (never for a made-up default).
     *
     * @return array{map: string, street_view: string}|null
     */
    public static function for(?float $lat, ?float $lng): ?array
    {
        if ($lat === null || $lng === null) {
            return null;
        }

        $point = self::point($lat, $lng);

        return [
            // A pin at the point.
            'map' => 'https://www.google.com/maps/search/?'.http_build_query(['api' => 1, 'query' => $point]),
            // Google opens the street-level photo taken closest to the point, where it has any.
            'street_view' => 'https://www.google.com/maps/@?'.http_build_query(['api' => 1, 'map_action' => 'pano', 'viewpoint' => $point]),
        ];
    }

    private static function point(float $lat, float $lng): string
    {
        return round($lat, 7).','.round($lng, 7);
    }
}
