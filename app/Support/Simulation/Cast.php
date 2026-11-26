<?php

namespace App\Support\Simulation;

/**
 * DEMO DATA ONLY. Who is in the made-up world of bloodlink:simulate. Every organization and person here
 * is invented. Take an entry out of a list and the next run leaves it out.
 */
class Cast
{
    /**
     * The organizations, keyed by the middle of their sign-in address (sim.{key}@bloodlink.demo).
     *
     * 'storage' is the "stores blood" answer on the registration form. One that does holds stock, takes
     * requests and runs drives all through the run; one that does not only posts drives near the end.
     * 'ahead' lists the drives still to come when the run is over, as days after its last day (2 is the day
     * after the run is built).
     * 'joins' is how far into the run an approved one signs up (0 the first day, 1 the last). 'daysAgo' is
     * counted back from the end: when an applicant signed up, or when a suspended one was suspended.
     * 'size' is its activity next to the first blood bank. 'at' is its place on the maps, used only with
     * --on-map (points around Davao City). Keep 'bank' first: the demand history and the tests use it.
     */
    public const ORGANIZATIONS = [
        // Approved, with blood storage.
        'bank' => ['name' => Simulator::ORG_NAME, 'type' => 'blood_bank', 'storage' => true, 'status' => 'approved', 'joins' => 0.0, 'size' => 1.0, 'ahead' => [2, 11, 19], 'at' => [7.0907, 125.6087]],
        'hospital' => ['name' => 'Bayanihan General Hospital (not real)', 'type' => 'hospital', 'storage' => true, 'status' => 'approved', 'joins' => 0.3, 'size' => 0.5, 'ahead' => [6, 17], 'at' => [7.0648, 125.6079]],
        'kalinga' => ['name' => 'Kalinga Blood Donors Society (not real)', 'type' => 'ngo', 'storage' => true, 'status' => 'approved', 'joins' => 0.55, 'size' => 0.35, 'ahead' => [3, 13], 'at' => [7.1105, 125.6244]],

        // Approved, without blood storage.
        'clinic' => ['name' => 'San Roque Community Clinic (not real)', 'type' => 'hospital', 'storage' => false, 'status' => 'approved', 'joins' => 0.7, 'ahead' => [4, 18], 'at' => [7.0486, 125.5881]],
        'lingap' => ['name' => 'Lingap Kapwa Charity (not real)', 'type' => 'ngo', 'storage' => false, 'status' => 'approved', 'joins' => 0.75, 'ahead' => [8], 'at' => [7.0832, 125.5953]],
        'youth' => ['name' => 'Barangay Maligaya Youth Council (not real)', 'type' => 'other', 'storage' => false, 'status' => 'approved', 'joins' => 0.85, 'ahead' => [15], 'at' => [7.0721, 125.6301]],

        // Signed up only: waiting for an administrator, turned down, or suspended.
        'damayan' => ['name' => 'Damayan Blood Station (not real)', 'type' => 'blood_bank', 'storage' => true, 'status' => 'pending', 'daysAgo' => 3, 'at' => [7.0975, 125.5902]],
        'pagasa' => ['name' => 'Pag-asa Volunteer Network (not real)', 'type' => 'ngo', 'storage' => false, 'status' => 'pending', 'daysAgo' => 1, 'at' => [7.0561, 125.6212]],
        'mabuhay' => ['name' => 'Mabuhay Wellness Center (not real)', 'type' => 'other', 'storage' => false, 'status' => 'rejected', 'daysAgo' => 20, 'at' => [7.0790, 125.6150],
            'reason' => 'The document uploaded is not signed. Please send a signed copy of your registration.'],
        'northside' => ['name' => 'Northside Family Hospital (not real)', 'type' => 'hospital', 'storage' => false, 'status' => 'suspended', 'joins' => 0.5, 'daysAgo' => 5, 'at' => [7.1210, 125.6050],
            'reason' => 'The permit on file has expired. Send the renewed permit to be reinstated.'],
    ];

    /** Members who signed up in the last days of the run, and their donor card (null: none yet). */
    public const NEWCOMERS = [
        ['daysAgo' => 9, 'card' => 'pending'],
        ['daysAgo' => 6, 'card' => 'rejected'],
        ['daysAgo' => 5, 'card' => null],
        ['daysAgo' => 3, 'card' => 'pending'],
        ['daysAgo' => 2, 'card' => null],
        ['daysAgo' => 1, 'card' => 'pending'],
    ];

    /** How many more members register on days spread through the run, besides those there from the first. */
    public const JOINERS = 60;

    /**
     * The drives staff post, used in turn: what and where, the hours, and what donors are told. 'notes' is
     * added under the usual eligibility list, 'types' asks for particular blood types, and 'limit' is the
     * number of places.
     */
    public const DRIVES = [
        ['title' => 'Barangay Bayanihan Blood Drive', 'place' => 'Barangay Hall', 'start' => '08:00', 'end' => '15:00',
            'about' => 'A community drive at the barangay hall. Walk-ins are welcome.'],
        ['title' => 'Campus Youth Blood Drive', 'place' => 'State College Gymnasium', 'start' => '09:00', 'end' => '16:00',
            'about' => 'For students, staff and their families.', 'notes' => 'Students, please bring your school ID.'],
        ['title' => 'Saturday Market Donation Day', 'place' => 'Public Market', 'start' => '07:00', 'end' => '12:00',
            'about' => 'Give blood before you shop. Morning only.', 'limit' => 20],
        ['title' => 'City Plaza Mobile Blood Drive', 'place' => 'City Plaza', 'start' => '10:00', 'end' => '15:00',
            'about' => 'The mobile unit parks beside the plaza stage.', 'types' => ['O+', 'O-']],
        ['title' => 'Fun Run Blood Drive', 'place' => 'Sports Complex', 'start' => '06:00', 'end' => '11:00',
            'about' => 'Held beside a community fun run.', 'notes' => 'Give blood after resting, not straight after running.'],
        ['title' => 'Company Wellness Day Drive', 'place' => 'Business Center Function Hall', 'start' => '13:00', 'end' => '17:00',
            'about' => 'An afternoon drive for employees and visitors.', 'limit' => 25],
        ['title' => 'Weekend Community Blood Drive', 'place' => 'Covered Court', 'start' => '08:00', 'end' => '12:00',
            'about' => 'A short weekend drive close to home.'],
        ['title' => 'Fire Station Open House Drive', 'place' => 'Central Fire Station', 'start' => '09:00', 'end' => '14:00',
            'about' => 'Meet the responders and give blood.', 'types' => ['A+', 'B+', 'O+']],
    ];

    private const FIRST_NAMES = [
        'Maria', 'Jose', 'Ana', 'Juan', 'Liza', 'Mark', 'Angel', 'Paolo', 'Grace', 'Ramon',
        'Joy', 'Carlo', 'Rhea', 'Daniel', 'Kim', 'Arnel', 'Bea', 'Noel', 'Cheryl', 'Ivan',
    ];

    private const LAST_NAMES = [
        'Santos', 'Reyes', 'Cruz', 'Bautista', 'Garcia', 'Mendoza', 'Torres',
        'Flores', 'Villanueva', 'Ramos', 'Aquino', 'Navarro', 'Salazar', 'Castillo',
    ];

    /** A made-up full name. Every number below 280 gives a different one. */
    public static function name(int $n): string
    {
        $first = count(self::FIRST_NAMES);

        return self::FIRST_NAMES[$n % $first].' '.self::LAST_NAMES[($n % $first + intdiv($n, $first)) % count(self::LAST_NAMES)];
    }
}
