<?php

namespace App\Support\Stock;

use Illuminate\Support\Str;

/**
 * Small wordings the stock code shares: how a facility name and a run of bag numbers read in a
 * movement's reference, an audit entry or a message.
 */
final class StockLabels
{
    /**
     * A facility name as staff typed or picked it, with spaces tidied, for a movement's reference.
     */
    public static function facilityName(string $name): string
    {
        return Str::limit(trim(preg_replace('/\s+/', ' ', $name)), 120, '');
    }

    /**
     * "BL-3-2026-000012" for one bag, "BL-3-2026-000012 to BL-3-2026-000014" for several.
     *
     * @param  list<string>  $numbers
     */
    public static function bagRange(array $numbers): string
    {
        return count($numbers) > 1 ? reset($numbers).' to '.end($numbers) : (string) reset($numbers);
    }
}
