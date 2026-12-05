<?php

namespace App\Support;

/**
 * The Philippine cities and municipalities a city field accepts (resources/data/philippine-places.php, from the
 * PSA's PSGC). Every city field offers them as a list (partials.place-options) and saves the listed name, so a
 * donor and a blood bank in the same city are written the same way and DonorAlerts can match them.
 *
 * Towns with the same name in different provinces (Carmen, Santo Tomas, ...) are saved as the same text, since
 * only the city is stored: a known limit.
 */
class PhilippinePlaces
{
    /** @var array<int, array{0: string, 1: string}>|null */
    private static ?array $places = null;

    /** @var array<string, string>|null key => listed name */
    private static ?array $byKey = null;

    /**
     * Every place as [name, province], sorted by name.
     *
     * @return array<int, array{0: string, 1: string}>
     */
    public static function all(): array
    {
        return self::$places ??= require resource_path('data/philippine-places.php');
    }

    /**
     * The listed name for what someone typed ("city of panabo", "Panabo" and "PANABO CITY" are all
     * "Panabo City"), or null when the place is not on the list.
     */
    public static function find(?string $typed): ?string
    {
        $typed = self::tidy((string) $typed);
        if ($typed === '') {
            return null;
        }

        if (self::$byKey === null) {
            self::$byKey = [];
            // An exact name wins over a looser match ("Samal" is a town in Bataan, "Samal City" is in Davao del Norte).
            foreach (self::all() as [$name]) {
                self::$byKey['='.mb_strtolower($name)] ??= $name;
            }
            foreach (self::all() as [$name]) {
                self::$byKey[self::key($name)] ??= $name;
            }
        }

        return self::$byKey['='.mb_strtolower($typed)] ?? self::$byKey[self::key($typed)] ?? null;
    }

    /**
     * The lower-case ways a city may have been written, for matching stored text in SQL. Cities typed before
     * the list ("Davao", "City of Davao") still match "Davao City".
     *
     * @return array<int, string>
     */
    public static function spellings(?string $city): array
    {
        $base = self::key((string) $city);
        if ($base === '') {
            return [];
        }

        return array_values(array_unique([
            mb_strtolower(self::tidy((string) $city)),
            $base,
            $base.' city',
            'city of '.$base,
        ]));
    }

    /** One key for every way of writing a place: lower case, no "City of" or "City", ñ as n. */
    private static function key(string $place): string
    {
        $place = mb_strtolower(self::tidy($place));
        $place = preg_replace('/\s*\(capital\)$/u', '', $place);
        $place = preg_replace('/^(?:.*\s)?city of\s+/u', '', $place);
        $place = preg_replace('/\s+city$/u', '', $place);

        return str_replace('ñ', 'n', trim($place));
    }

    private static function tidy(string $place): string
    {
        return trim(preg_replace('/\s+/u', ' ', $place));
    }
}
