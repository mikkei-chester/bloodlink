<?php

namespace App\Support;

/**
 * Blood request statuses in the fixed order and colours every chart in the app uses.
 * The fills were validated together (2026-10-14): each passes contrast against a white card
 * and stays distinct under colour blindness. Always show them with a label and a count.
 */
class RequestStatuses
{
    public const ALL = [
        'open' => ['Pending', '#B87A00'],
        'awaiting_stock' => ['Awaiting stock', '#2C6BA6'],
        'fulfilled' => ['Fulfilled', '#2F7B4C'],
        'expired' => ['Expired', '#8A5FA8'],
    ];

    /**
     * Segments for partials.status-bar: [label, count, colour] per status, in order.
     *
     * @param  iterable<string, int>  $counts  counts keyed by status (open, awaiting_stock, ...)
     */
    public static function segments(iterable $counts): array
    {
        $counts = collect($counts);

        return collect(self::ALL)
            ->map(fn ($meta, $status) => [$meta[0], (int) ($counts[$status] ?? 0), $meta[1]])
            ->values()
            ->all();
    }
}
