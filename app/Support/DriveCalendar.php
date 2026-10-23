<?php

namespace App\Support;

use App\Models\DonationDrive;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * A donation drive as a calendar event: an .ics file (made here, nothing sent anywhere) and a Google
 * Calendar link (which sends the drive's public details to Google only when the member clicks it).
 *
 * A drive with no start time is an all-day event. With a start but no end time, the event is given one
 * hour as a placeholder and its description says the end time was not set.
 */
class DriveCalendar
{
    /** @return array{allDay: bool, start: CarbonInterface, end: CarbonInterface, title: string, location: string, details: string} */
    public static function event(DonationDrive $drive): array
    {
        $tz = config('app.display_timezone');
        $day = $drive->date->toDateString();
        $allDay = ! $drive->start_time;
        $start = $drive->startsAt();
        $end = match (true) {
            $allDay => $start->copy()->addDay(),
            (bool) $drive->end_time => Carbon::parse($day.' '.$drive->end_time, $tz),
            default => $start->copy()->addHour(),
        };

        $details = collect([
            'Blood donation drive by '.($drive->organization->org_name ?? 'a BloodLink organization').'.',
            $drive->description,
            $drive->start_time && ! $drive->end_time ? 'End time not set by the organizer.' : null,
            'Details: '.route('ui.donationDriveDetails', $drive),
        ])->filter()->implode("\n");

        return [
            'allDay' => $allDay,
            'start' => $start,
            'end' => $end,
            'title' => 'Blood donation: '.$drive->title,
            'location' => $drive->address ? $drive->address.', '.$drive->city : $drive->city,
            'details' => $details,
        ];
    }

    public static function ics(DonationDrive $drive): string
    {
        $e = self::event($drive);
        $when = $e['allDay']
            ? ['DTSTART;VALUE=DATE:'.$e['start']->format('Ymd'), 'DTEND;VALUE=DATE:'.$e['end']->format('Ymd')]
            : ['DTSTART:'.self::utc($e['start']), 'DTEND:'.self::utc($e['end'])];

        $lines = array_merge([
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//BloodLink//Donation drives//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:drive-'.$drive->id.'@'.(parse_url(config('app.url'), PHP_URL_HOST) ?: 'bloodlink'),
            'DTSTAMP:'.self::utc(now()),
        ], $when, [
            'SUMMARY:'.self::escape($e['title']),
            'LOCATION:'.self::escape($e['location']),
            'DESCRIPTION:'.self::escape($e['details']),
            'URL:'.route('ui.donationDriveDetails', $drive),
            'END:VEVENT',
            'END:VCALENDAR',
        ]);

        return implode("\r\n", $lines)."\r\n";
    }

    public static function googleUrl(DonationDrive $drive): string
    {
        $e = self::event($drive);
        $dates = $e['allDay']
            ? $e['start']->format('Ymd').'/'.$e['end']->format('Ymd')
            : self::utc($e['start']).'/'.self::utc($e['end']);

        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => $e['title'],
            'dates' => $dates,
            'location' => $e['location'],
            'details' => $e['details'],
        ]);
    }

    private static function utc(CarbonInterface $at): string
    {
        return $at->copy()->utc()->format('Ymd\THis\Z');
    }

    /** Text values in an .ics file escape backslashes, commas, semicolons and line breaks. */
    private static function escape(string $text): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\\;', '\\,', '\\n', '\\n'], $text);
    }
}
