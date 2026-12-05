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

    // Days a bag of whole blood keeps when an organization does not enter an expiry date: 35 days at
    // 1-6 °C in CPDA-1, the usual bag (CPD, CP2D and ACD bags keep 21). Sources: SPMC Davao blood service
    // via SunStar Davao (35 days for whole blood), 21 CFR 610.53 (US FDA dating table), AABB via
    // Scitepress 2019. 42 days applies only to red cells in additive solution, which BloodLink does not
    // track. Still to confirm against a DOH NVBSP document; staff can always enter the label's date.
    'shelf_life_days' => 35,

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

    // Members signed up for a drive are reminded the day before and again on the morning of the drive
    // (bloodlink:update-drives), from this hour Manila time, so nobody gets a reminder at midnight.
    'drive_reminders' => [
        'same_day_from_hour' => 6,
    ],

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
    // detour factor, at an average city driving speed with traffic for the first `city_km` of road and
    // an open-road speed after that (one city speed for every distance gave "387 km, about 20 h").
    // Beyond `max_km` in a straight line no time is given at all: such a trip may cross the sea, and the
    // member is pointed to the Directions link instead. All are working assumptions, not Philippine
    // data (road networks are usually 1.2-1.4 times the straight line); adjust them to local conditions.
    // The same estimate is worked out in NearbyFacilities::driveMinutes, Request Blood and find-drive.js.
    'travel_estimate' => [
        'road_factor' => 1.3,
        'speed_kmh' => 25,
        'city_km' => 15,
        'open_road_speed_kmh' => 50,
        'max_km' => 100,
    ],

    // Units expiring within this many days are listed under "Expiring soon".
    'expiring_soon_days' => 7,

    // Days used for the wastage figure on the stock page.
    'wastage_window_days' => 30,

    // Stock status by days of supply: units on hand divided by average daily use, where daily use is the
    // units dispatched over the last `usage_window_days` (or since the organization joined, if sooner).
    // Sources (checked 2026-11-03; foreign, so still to be confirmed for the Philippines):
    // - Canadian Blood Services, "Legend - Daily Red Cell and Platelet Inventory Status Report", red cell
    //   levels per the National Plan for the Management of Shortages of Labile Blood Components:
    //   GREEN more than 3 days, AMBER 2-3 days, RED under 2 days.
    //   https://sang.ca/sites/default/files/Report-Legend.pdf
    // - America's Blood Centers: 3 or more days meets normal demand, 2 days is low, 1 day or less critical.
    // - Ontario Regional Blood Coordinating Network, "Determining your inventory": a hospital's optimal red
    //   cell inventory is 6-9 days on hand (10-12 for remote sites), from average daily use over 90 days.
    //   https://transfusionontario.org/en/step-1-determining-your-inventory-for-blood-components-2/
    // So: critical is RED, low is AMBER (3.0 days still counts as low), and oversupply starts above the top
    // of Ontario's optimal range. The 30-day window is kept, not Ontario's 90: BloodLink organizations have
    // little history yet, and a short window reacts sooner when use rises.
    'stock' => [
        'usage_window_days' => 30,
        'critical_days' => 2,      // under this many days of supply is critical (CBS RED)
        'low_days' => 3,           // this many days or fewer is low (CBS AMBER: 2-3 days)
        'oversupply_days' => 9,    // over this is oversupply (above Ontario's 6-9 day optimum)
        'min_units' => 2,          // fewer units than this is always critical
        'low_units' => 5,          // with no dispatch history yet, fewer than this is low
        'min_surplus_units' => 10, // never call fewer units than this oversupply
    ],

];
