<?php

/*
 * Blood handling rules in one place. Figures marked "unconfirmed" are working values from
 * foreign or secondary sources and should be checked with the adviser or the Philippine Red Cross.
 */

return [

    // Months a donor waits after a whole-blood donation before giving again. Philippine sources
    // (GMA 2023, Philstar 2018, Inquirer citing PRC) give "every three months"; still unconfirmed
    // against an official DOH or PRC document.
    'donation_interval_months' => 3,

    // Days a bag of whole blood keeps when an organization does not enter an expiry date.
    // 42 days is the figure for red cells in additive solution (CPDA-1 bags keep 35); unconfirmed for the Philippines.
    'shelf_life_days' => 42,

    // One unit is one bag of whole blood. Standard bags hold 450 mL (plus or minus 10%) and 500 mL bag
    // systems exist, so a bag's recorded volume must fall in this range. Study-guide figures, unconfirmed
    // for the Philippines. Blood components (red cells, plasma, platelets) are not tracked separately.
    'bag_volume_ml' => 450,
    'bag_volume_min_ml' => 405,
    'bag_volume_max_ml' => 550,

    // A whole-blood donation draws about 450 mL, one unit, so one person's donation is always one bag.
    // (PRC donor guidance and other Philippine sources; unconfirmed against an official DOH document.)
    // Bags that arrive any other way, such as a transfer, go through Record intake.
    'bags_per_donation' => 1,

    // Telling donors that blood is needed (App\Support\DonorAlerts). At most this many donors are told
    // at once, and an organization can call donors for the same blood type once per cooldown.
    'donor_alerts' => [
        'max_recipients' => 100,
        'call_cooldown_hours' => 24,
    ],

    // Automatic stock alerts (App\Support\StockAlerts). After any stock change, a blood type that falls to
    // one of the statuses above is flagged to the organization's staff; the statuses listed here are also
    // emailed to administrators. Only out of stock goes to administrators so they are not flooded: a
    // working choice, not a published rule. Donors are never told automatically: staff decide whether
    // to call donors from the stock page.
    'stock_alerts' => [
        'notify_admins' => ['out_of_stock'],

        // Where the check runs. With Redis installed set STOCK_ALERTS_QUEUE=failover (Redis first, the
        // database queue if Redis is down) and STOCK_ALERTS_LOCK_STORES=redis,database (the per-type lock,
        // same order). Empty means the app's default queue and cache. Only this pipeline uses Redis, so a
        // Redis outage never slows down or breaks the rest of the site.
        'queue_connection' => env('STOCK_ALERTS_QUEUE') ?: null,
        'lock_stores' => array_values(array_filter(explode(',', (string) env('STOCK_ALERTS_LOCK_STORES', '')))),
    ],

    // Travel time shown next to a distance ("about 12 min by car"). It is an estimate made in the
    // browser, so the member's location is never sent anywhere: straight-line distance times a road
    // detour factor, at an average city driving speed with traffic. Both are working assumptions
    // (road networks are usually 1.2-1.4 times the straight line); adjust them to local conditions.
    'travel_estimate' => [
        'road_factor' => 1.3,
        'speed_kmh' => 25,
    ],

    // Units expiring within this many days are listed under "Expiring soon".
    'expiring_soon_days' => 7,

    // Days used for the wastage figure on the stock page.
    'wastage_window_days' => 30,

    // Stock status by days of supply: units on hand divided by average daily use, where daily use is the
    // units dispatched over the last `usage_window_days` (or since the organization joined, if sooner).
    // Bands follow Canadian Blood Services' days-of-supply approach; the cutoffs are unconfirmed and the
    // oversupply line is a judgment call, not a published figure.
    'stock' => [
        'usage_window_days' => 30,
        'critical_days' => 2,      // under this many days of supply is critical
        'low_days' => 4,           // under this is low
        'oversupply_days' => 7,    // over this is oversupply
        'min_units' => 2,          // fewer units than this is always critical
        'low_units' => 5,          // with no dispatch history yet, fewer than this is low
        'min_surplus_units' => 10, // never call fewer units than this oversupply
    ],

];
