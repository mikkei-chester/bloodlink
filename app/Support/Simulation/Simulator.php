<?php

namespace App\Support\Simulation;

use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\DonationDrive;
use App\Models\DonorProfile;
use App\Models\DriveSignup;
use App\Models\Organization;
use App\Models\SimulationRun;
use App\Models\User;
use App\Notifications\BloodRequestStatusUpdated;
use App\Support\DonorAlerts;
use App\Support\Stock\DispatchBloodRequest;
use App\Support\Stock\DispatchResult;
use App\Support\Stock\LogDriveDonation;
use App\Support\Stock\RecordIntake;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * DEMO DATA ONLY. Plays a made-up blood bank forward one day at a time, from `$days` days ago to
 * yesterday, so the stock page, the demand forecast and the alerts have history without waiting months.
 * `php artisan bloodlink:simulate` is the way in; this class is the engine.
 *
 * It does not fake rows. Every day it moves the clock (Carbon test-now) and then does what people and
 * the server would do, through the same code the website uses: the scheduled commands of
 * routes/console.php, DispatchBloodRequest, RecordIntake, LogDriveDonation, DonorAlerts and the stock
 * alerts, so the unit ledger, counters, movements, notifications and audit entries behave as in real use.
 * Two small things are repeated here because they live in controllers (posting a request and confirming
 * its priority, posting a drive and signing up for one); each is marked below.
 *
 * What keeps it away from real data:
 *
 *  - its own bank, its own staff, donors and requesters (sim.*@bloodlink.demo), in a city no real member
 *    has ("Simulation City"), so no real donor is ever matched or alerted;
 *  - a bank without map coordinates, named "(not real)";
 *  - mail is sent to the array driver (nothing leaves the machine), the queue runs inline, and
 *    administrators are not alerted (they are real people) while it runs;
 *  - the scheduled commands are run with --simulated-only (see SimulatedWorld), because with the clock
 *    in the past they would otherwise act on every organization and donor;
 *  - the accounts and the audit entries carry the run's id (simulation_runs), so remove() deletes exactly
 *    those and no other rows.
 *
 * The numbers below (how many requests a day, which blood types, how many donors turn up) are working
 * assumptions to make a believable bank. They are not measured Philippine data, and the forecast panel
 * already says demo requests are not real demand.
 *
 * The same seed gives the same world, so a result can be repeated.
 */
class Simulator
{
    public const CITY = 'Simulation City';

    public const ORG_NAME = 'Simulated City Blood Bank (not real)';

    public const PASSWORD = 'password';

    public const STAFF_EMAIL = 'sim.bank@bloodlink.demo';

    public const NOTE = '[Simulated] Generated request.';

    /**
     * The scheduled commands of routes/console.php and the minute each runs at, in order. A test checks
     * this list against the scheduler so the two cannot drift apart.
     */
    public const JOBS = [
        'bloodlink:update-drives' => 5,
        'bloodlink:expire-units' => 10,
        'bloodlink:expire-requests' => 15,
        'bloodlink:check-stock' => 20,
        'bloodlink:expiring-alerts' => 25,
        'bloodlink:eligibility-reminders' => 30,
    ];

    /** Working assumptions: share of people by blood type (not sourced) ... */
    private const POPULATION = ['O+' => 41, 'A+' => 20, 'B+' => 24, 'AB+' => 6, 'O-' => 2, 'A-' => 1.5, 'B-' => 1.5, 'AB-' => 0.5];

    /** ... and share of requests by blood type (not sourced). */
    private const DEMAND = ['O+' => 36, 'A+' => 22, 'B+' => 23, 'AB+' => 6, 'O-' => 4, 'A-' => 3, 'B-' => 4, 'AB-' => 2];

    private const DONORS = 80;

    private const REQUESTERS = 8;

    private Randomizer $rng;

    private SimulationRun $run;

    private Organization $org;

    private User $staff;

    /** @var array<int, array{user: User, type: string, propensity: float, last: ?string}> keyed by user id */
    private array $donors = [];

    /** @var list<User> */
    private array $requesters = [];

    /** @var array<int, string> request id => the date staff first look at it */
    private array $reviewOn = [];

    /** @var array<int, string> request id => the date it was first held for stock */
    private array $heldSince = [];

    /** @var array<string, list<array{0: int, 1: int}>> date => [drive id, user id] sign-ups that happen that day */
    private array $signupPlan = [];

    /** @var array<int, array<int, bool>> drive id => user id => will turn up */
    private array $turnsUp = [];

    private ?string $nextDriveOn = null;

    private int $driveCount = 0;

    private string $tz;

    /** @var array<string, mixed> config values to put back when the run ends */
    private array $savedConfig = [];

    public function __construct(private int $seed, private int $days)
    {
        $this->rng = new Randomizer(new Mt19937($seed));
        $this->tz = config('app.display_timezone');
    }

    /**
     * Run the simulation and return its record. $onDay is called after each simulated day with the day
     * number, the total and the date, for a progress bar.
     */
    public function run(?Closure $onDay = null): SimulationRun
    {
        $end = now()->localDate()->subDay();
        [$start, $this->days] = self::window($this->days, $end);

        $this->isolate();

        try {
            $this->run = SimulationRun::create([
                'seed' => $this->seed,
                'days' => $this->days,
                'starts_on' => $start->toDateString(),
                'ends_on' => $end->toDateString(),
                'status' => 'running',
            ]);
            SimulationRun::setActive($this->run->id);

            $this->setNow($start->toDateString(), 8 * 60);
            DB::transaction(fn () => $this->buildWorld($start->toDateString()));

            $day = $start->copy();
            for ($i = 1; $i <= $this->days; $i++) {
                // One commit a day instead of one per statement: much faster on a database that flushes to
                // disk on every commit. The stock-level checks the ledger queues for after commit then run
                // at the end of each simulated day, still at that day's clock.
                DB::transaction(fn () => $this->simulateDay($day->toDateString(), $i));
                if ($onDay) {
                    $onDay($i, $this->days, $day->toDateString());
                }
                $day->addDay();
            }

            // Back to the real clock, and one pass of the scheduled commands for today, so what is due
            // today at the simulated bank (a drive happening now, bags expiring) is up to date. Still
            // only that bank: mail goes nowhere here, so a real reminder would be lost.
            Carbon::setTestNow();
            $this->actAs(null);
            $this->runJobs();

            AuditLog::system('Simulation Finished', "Simulated {$this->days} day(s) ({$start->toDateString()} to {$end->toDateString()}), seed {$this->seed}.");

            $this->run->update(['status' => 'completed', 'summary' => $this->summary()]);
        } finally {
            Carbon::setTestNow();
            $this->actAs(null);
            SimulationRun::setActive(null);
            $this->restore();
        }

        return $this->run->fresh();
    }

    /**
     * The first day and the length of a run of about $days days ending on $end. A run of two months or
     * more starts on the first of a month, shortening it by up to a month, so the month-by-month demand
     * history has no partial first month (a short first month would distort the forecast models).
     *
     * @return array{0: Carbon, 1: int}
     */
    public static function window(int $days, Carbon $end): array
    {
        $start = $end->copy()->subDays($days - 1);

        if ($days >= 60 && $start->day !== 1) {
            $start = $start->copy()->addMonthNoOverflow()->startOfMonth();
            $days = (int) floor($start->diffInDays($end)) + 1;
        }

        return [$start, $days];
    }

    /**
     * Take away everything a simulation made and nothing else: the simulated accounts, their bank and
     * all that hangs off it, and the audit entries written during a run. Returns what was removed.
     *
     * @return array<string, int>
     */
    public static function remove(): array
    {
        return DB::transaction(function () {
            $userIds = User::whereNotNull('simulation_run_id')->pluck('id');
            $orgIds = Organization::whereIn('user_id', $userIds)->pluck('id');

            $removed = [
                'requests' => BloodRequest::where(fn ($q) => $q->whereIn('organization_id', $orgIds)->orWhereIn('requester_id', $userIds))->count(),
                'bags' => BloodUnit::whereIn('organization_id', $orgIds)->count(),
                'accounts' => $userIds->count(),
            ];

            // Requests and donations are kept by their own rules when an account or bank goes (their link
            // is set to null), so they are deleted first, explicitly.
            BloodRequest::where(fn ($q) => $q->whereIn('organization_id', $orgIds)->orWhereIn('requester_id', $userIds))->delete();
            Donation::where(fn ($q) => $q->whereIn('donor_id', $userIds)->orWhereIn('organization_id', $orgIds))->delete();
            DB::table('notifications')->where('notifiable_type', User::class)->whereIn('notifiable_id', $userIds)->delete();
            $removed['audit_entries'] = AuditLog::whereNotNull('simulation_run_id')->delete();

            // The bank takes its bags, counters, movements, drives, sign-ups and alerts with it.
            Organization::whereIn('id', $orgIds)->delete();
            User::whereIn('id', $userIds)->get()->each->delete();
            SimulationRun::query()->delete();

            return $removed;
        });
    }

    // ---- Keeping the run away from real people

    private function isolate(): void
    {
        $this->savedConfig = [
            'mail.default' => config('mail.default'),
            'queue.default' => config('queue.default'),
            'cache.default' => config('cache.default'),
            'blood.stock_alerts.notify_admins' => config('blood.stock_alerts.notify_admins'),
            'blood.stock_alerts.queue_connection' => config('blood.stock_alerts.queue_connection'),
            'blood.stock_alerts.lock_stores' => config('blood.stock_alerts.lock_stores'),
        ];

        config([
            'mail.default' => 'array',
            'queue.default' => 'sync',
            // The stock-alert check takes a lock per blood type; one process needs no shared lock store,
            // and the database one costs a write or two for every check.
            'cache.default' => 'array',
            'blood.stock_alerts.notify_admins' => [],
            'blood.stock_alerts.queue_connection' => null,
            'blood.stock_alerts.lock_stores' => [],
        ]);
        app('mail.manager')->purge();
    }

    private function restore(): void
    {
        config($this->savedConfig);
        app('mail.manager')->purge();
    }

    // ---- The world

    private function buildWorld(string $startDate): void
    {
        $hash = Hash::make(self::PASSWORD);

        $this->staff = $this->makeUser('Simulated Blood Bank Staff', self::STAFF_EMAIL, $hash);
        $this->org = Organization::create([
            'user_id' => $this->staff->id,
            'org_name' => self::ORG_NAME,
            'org_type' => 'blood_bank',
            'verification_status' => 'approved',
            'verified_at' => now(),
            'phone' => '(000) 555 0100',
            'representative' => 'Simulated Representative',
            'position' => 'Blood Bank Supervisor',
            'city' => self::CITY,
            'has_blood_storage' => true,
            'facility_name' => self::ORG_NAME,
            'facility_address' => 'Simulated Street, '.self::CITY,
            'description' => 'A made-up blood bank created by bloodlink:simulate. Nothing here is real.',
        ]);

        foreach (range(1, self::REQUESTERS) as $n) {
            $this->requesters[] = $this->makeUser("Simulated Requester {$n}", "sim.requester{$n}@bloodlink.demo", $hash);
        }

        foreach (range(1, self::DONORS) as $n) {
            $user = $this->makeUser("Simulated Donor {$n}", "sim.donor{$n}@bloodlink.demo", $hash);
            $type = $this->weighted(self::POPULATION);
            $last = null;

            // About half already hold a donor card; the others get one when their first donation is logged.
            if ($this->chance(0.55)) {
                $last = $this->chance(0.5) ? Carbon::parse($startDate)->subDays($this->int(20, 150))->toDateString() : null;
                DonorProfile::create([
                    'user_id' => $user->id,
                    'blood_type' => $type,
                    'last_donation_date' => $last,
                    'is_available' => true,
                    'verification_status' => 'approved',
                    'verified_at' => now(),
                ]);
            }

            $this->donors[$user->id] = ['user' => $user, 'type' => $type, 'propensity' => 0.1 + $this->float() * 0.4, 'last' => $last];
        }

        AuditLog::system('Simulation Started', 'Simulated bank, '.self::REQUESTERS.' requesters and '.self::DONORS.' members created for a run of '.$this->days." day(s), seed {$this->seed}.");

        // Opening stock, so the first requests are not all held: a few bags of each type, by the usual rule.
        $this->actAs($this->staff);
        foreach (self::POPULATION as $type => $share) {
            app(RecordIntake::class)->handle($this->org, [
                'blood_type' => $type,
                'units' => max(1, (int) round($share / 5)),
                'source' => 'walk_in',
                'walk_in_name' => 'Opening stock',
            ], $this->staff);
        }
        $this->nextDriveOn = $startDate;
    }

    private function makeUser(string $name, string $email, string $hash): User
    {
        return User::forceCreate([
            'name' => $name,
            'email' => $email,
            'password' => $hash,
            'role' => 'requester',
            'city' => self::CITY,
            'email_verified_at' => now(),
            'terms_accepted_at' => now(),
            // Belt and braces with the array mail driver: a simulated account never gets an email.
            'email_notifications' => false,
            'drive_announcements' => true,
            'simulation_run_id' => $this->run->id,
        ]);
    }

    // ---- One day

    private function simulateDay(string $date, int $dayNumber): void
    {
        // 06:05-06:30: the scheduled jobs, with nobody signed in (their audit entries are "System").
        foreach (self::JOBS as $command => $minute) {
            $this->setNow($date, 6 * 60 + $minute);
            $this->actAs(null);
            $this->runJob($command);
        }

        // The rest of the day as a list of (minute, action), run in time order.
        $events = [[7 * 60, fn () => $this->memberSignups($date)], [9 * 60, fn () => $this->staffRound($date)]];

        if ($this->nextDriveOn !== null && $this->nextDriveOn <= $date) {
            $events[] = [$this->int(8 * 60, 10 * 60), fn () => $this->postDrive($date)];
        }

        for ($i = $this->poisson($this->requestRate($date, $dayNumber)); $i > 0; $i--) {
            $events[] = [$this->int(8 * 60, 17 * 60), fn () => $this->postRequest($date)];
        }

        for ($i = $this->poisson(0.2); $i > 0; $i--) {
            $events[] = [$this->int(8 * 60, 17 * 60), fn () => $this->walkInIntake($date)];
        }
        if ($this->chance(0.06)) {
            $events[] = [$this->int(8 * 60, 17 * 60), fn () => $this->registeredIntake($date)];
        }

        foreach (DonationDrive::where('organization_id', $this->org->id)->whereDate('date', $date)->where('status', '!=', 'cancelled')->get() as $drive) {
            $events[] = [10 * 60, fn () => $this->driveDay($drive->id, $date)];
        }

        usort($events, fn ($a, $b) => $a[0] <=> $b[0]);

        foreach ($events as [$minute, $action]) {
            $this->setNow($date, $minute);
            $action();
        }
    }

    /**
     * Requests a day: a working assumption, a little lower at weekends, growing about half over the run
     * and swinging a little through the year.
     */
    private function requestRate(string $date, int $dayNumber): float
    {
        $day = Carbon::parse($date);
        $weekend = $day->isWeekend() ? 0.6 : 1.1;
        $trend = 1 + 0.5 * ($dayNumber / max(1, $this->days));
        $season = 1 + 0.15 * sin(2 * M_PI * $day->month / 12);

        return 0.45 * $weekend * $trend * $season;
    }

    private function runJobs(): void
    {
        foreach (array_keys(self::JOBS) as $command) {
            $this->runJob($command);
        }
    }

    private function runJob(string $command): void
    {
        Artisan::call($command, ['--simulated-only' => true]);
    }

    // ---- Members

    /**
     * A member posts a blood request. This repeats the work of Member\BloodRequestController::store
     * (the row, the audit entry, telling donors), without the upload form.
     */
    private function postRequest(string $date): void
    {
        $requester = $this->pick($this->requesters);
        $this->actAs($requester);

        $request = BloodRequest::create([
            'requester_id' => $requester->id,
            'organization_id' => $this->org->id,
            'blood_type_needed' => $this->weighted(self::DEMAND),
            'units_needed' => (int) $this->weighted(['1' => 45, '2' => 30, '3' => 15, '4' => 7, '6' => 3]),
            'hospital_location' => 'Simulated General Hospital',
            'city' => self::CITY,
            'notes' => self::NOTE,
            'status' => 'open',
            'priority_confirmed' => false,
            'expires_at' => Carbon::parse($date)->addDays($this->int(3, 14)),
        ]);

        AuditLog::record('Request Posted', "Request #{$request->id} for {$request->units_needed} unit(s) of {$request->blood_type_needed} was posted.");
        DonorAlerts::forRequest($request);

        // Staff do not always look the same day.
        $this->reviewOn[$request->id] = Carbon::parse($date)->addDays((int) $this->weighted(['0' => 50, '1' => 35, '2' => 15]))->toDateString();
    }

    /**
     * A member signs up for a drive (repeats Member\DriveSignupController::store, minus the form).
     */
    private function memberSignups(string $date): void
    {
        foreach ($this->signupPlan[$date] ?? [] as [$driveId, $userId]) {
            $drive = DonationDrive::find($driveId);
            if (! $drive || ! $drive->signupsOpen()) {
                continue;
            }

            $this->actAs($this->donors[$userId]['user']);
            DriveSignup::updateOrCreate(
                ['drive_id' => $driveId, 'user_id' => $userId],
                ['status' => 'signed_up', 'reminded_at' => null, 'day_of_reminded_at' => null],
            );
            AuditLog::record('Drive Sign-up', "{$this->donors[$userId]['user']->name} signed up for drive \"{$drive->title}\".");
        }
        unset($this->signupPlan[$date]);
    }

    // ---- Staff

    /**
     * Staff review what has come in: confirm each request's priority (as Organization\BloodRequestController
     * ::confirmPriority does), dispatch it, and look again at the ones held for stock.
     */
    private function staffRound(string $date): void
    {
        $this->actAs($this->staff);

        $open = BloodRequest::where('organization_id', $this->org->id)->where('status', 'open')->where('priority_confirmed', false)->orderBy('id')->get();
        foreach ($open as $request) {
            if (($this->reviewOn[$request->id] ?? $date) > $date) {
                continue;
            }

            $urgency = $request->suggestedPriority();
            $request->update(['confirmed_urgency' => $urgency, 'priority_confirmed' => true]);
            $request->requester?->notify(new BloodRequestStatusUpdated($request, 'priority_confirmed', $urgency));
            AuditLog::record('Priority Confirmed', "Request #{$request->id} ({$request->blood_type_needed}) set to {$urgency}.");

            $this->dispatch($request, $date);
        }

        // Requests held for stock: staff look again once the bags are there, and now and then ask another
        // facility for a transfer after a couple of days (the usual real-life answer to a shortage).
        $held = BloodRequest::where('organization_id', $this->org->id)->where('status', 'awaiting_stock')->orderBy('id')->get();
        foreach ($held as $request) {
            $have = $this->bagsOnHand($request->blood_type_needed, $date);

            if ($have < $request->units_needed
                && isset($this->heldSince[$request->id])
                && Carbon::parse($this->heldSince[$request->id])->diffInDays(Carbon::parse($date)) >= 2
                && $this->chance(0.35)) {
                app(RecordIntake::class)->handle($this->org, [
                    'blood_type' => $request->blood_type_needed,
                    'units' => $request->units_needed - $have,
                    'source' => 'transfer',
                    'transfer_from' => 'Simulated Partner Hospital',
                ], $this->staff);
                $have = $this->bagsOnHand($request->blood_type_needed, $date);
            }

            if ($have >= $request->units_needed) {
                $this->dispatch($request, $date);
            }
        }
    }

    private function dispatch(BloodRequest $request, string $date): void
    {
        $result = app(DispatchBloodRequest::class)->handle($this->org, $request, $this->staff);

        if ($result->outcome === DispatchResult::AWAITING_STOCK) {
            $this->heldSince[$request->id] ??= $date;
        } else {
            unset($this->heldSince[$request->id]);
        }
    }

    private function bagsOnHand(string $type, string $date): int
    {
        return BloodUnit::where('organization_id', $this->org->id)
            ->where('blood_type', $type)
            ->where('status', 'available')
            ->whereDate('expires_at', '>=', $date)
            ->count();
    }

    /**
     * Staff post a drive (repeats Organization\DriveController::storeDrive), and members who could give
     * decide whether to sign up and whether they will turn up.
     */
    private function postDrive(string $date): void
    {
        $this->actAs($this->staff);

        $daysAhead = $this->int(8, 16);
        $driveDate = Carbon::parse($date)->addDays($daysAhead)->toDateString();
        $this->driveCount++;

        $drive = DonationDrive::create([
            'organization_id' => $this->org->id,
            'title' => "Simulated Barangay Blood Drive #{$this->driveCount}",
            'description' => 'A made-up drive created by bloodlink:simulate.',
            'city' => self::CITY,
            'date' => $driveDate,
            'start_time' => '08:00',
            'end_time' => '15:00',
            'status' => 'upcoming',
        ]);
        $drive->setBloodTypes([]);

        AuditLog::record('Drive Posted', "Posted drive \"{$drive->title}\" in {$drive->city} on {$drive->date->format('M j, Y')}.");
        DonorAlerts::forDrive($drive->fresh());

        $lastAllowed = Carbon::parse($driveDate)->subMonths((int) config('blood.donation_interval_months'))->toDateString();
        foreach ($this->donors as $id => $donor) {
            if (($donor['last'] === null || $donor['last'] <= $lastAllowed) && $this->chance($donor['propensity'])) {
                $on = Carbon::parse($date)->addDays($this->int(0, $daysAhead - 1))->toDateString();
                $this->signupPlan[$on][] = [$drive->id, $id];
                $this->turnsUp[$drive->id][$id] = $this->chance(0.72);
            }
        }

        $this->nextDriveOn = Carbon::parse($date)->addDays($this->int(14, 24))->toDateString();
    }

    /**
     * The day of a drive: those who signed up and turn up give a bag; some are turned away at screening
     * (logged as not donating); walk-ins come too. One person is logged once per drive, a rule the drive
     * page enforces with validation, so it is kept here by only walking the sign-up list once.
     */
    private function driveDay(int $driveId, string $date): void
    {
        $this->actAs($this->staff);
        $drive = DonationDrive::find($driveId);
        $log = app(LogDriveDonation::class);
        $minute = 10 * 60;

        foreach ($drive->activeSignups()->pluck('user_id') as $userId) {
            if (! ($this->turnsUp[$driveId][$userId] ?? false)) {
                continue; // a no-show leaves no row, as on the drive page
            }

            $donor = $this->donors[$userId];
            $lastAllowed = Carbon::parse($date)->subMonths((int) config('blood.donation_interval_months'))->toDateString();
            $fit = ($donor['last'] === null || $donor['last'] <= $lastAllowed) && ! $this->chance(0.07);

            $this->setNow($date, min($minute += 2, 14 * 60));
            $result = $log->handle($this->org, $drive, ['blood_type' => $donor['type'], 'attended' => $fit, 'donor_id' => $userId], $this->staff);

            if ($result->logged() && $fit) {
                $this->donors[$userId]['last'] = $date;
            }
        }

        for ($i = $this->poisson(2.5); $i > 0; $i--) {
            $this->setNow($date, min($minute += 2, 14 * 60));
            $log->handle($this->org, $drive, ['blood_type' => $this->weighted(self::POPULATION), 'attended' => true, 'walk_in_name' => 'Walk-in donor'], $this->staff);
        }
    }

    private function walkInIntake(string $date): void
    {
        $this->actAs($this->staff);
        app(RecordIntake::class)->handle($this->org, [
            'blood_type' => $this->weighted(self::POPULATION),
            'units' => 1,
            'source' => 'walk_in',
            'walk_in_name' => 'Walk-in donor',
        ], $this->staff);
    }

    /** A registered member gives at the facility itself (Record intake, "registered donor"). */
    private function registeredIntake(string $date): void
    {
        $lastAllowed = Carbon::parse($date)->subMonths((int) config('blood.donation_interval_months'))->toDateString();
        $eligible = array_keys(array_filter($this->donors, fn ($d) => $d['last'] === null || $d['last'] <= $lastAllowed));
        if ($eligible === []) {
            return;
        }

        $id = $this->pick($eligible);
        $this->actAs($this->staff);
        $result = app(RecordIntake::class)->handle($this->org, [
            'blood_type' => $this->donors[$id]['type'],
            'units' => 1,
            'source' => 'drive',
            'reference_id' => $id,
        ], $this->staff);

        if ($result->recorded()) {
            $this->donors[$id]['last'] = $date;
        }
    }

    // ---- The end

    /**
     * @return array<string, mixed>
     */
    private function summary(): array
    {
        $orgId = $this->org->id;
        $requests = BloodRequest::where('organization_id', $orgId)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $bags = BloodUnit::where('organization_id', $orgId)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return [
            'requests' => $requests->sum(),
            'requests_by_status' => $requests->all(),
            'bags_recorded' => $bags->sum(),
            'bags_by_status' => $bags->all(),
            'drives' => DonationDrive::where('organization_id', $orgId)->count(),
            'stock_alerts_opened' => DB::table('stock_alerts')->where('organization_id', $orgId)->count(),
            'audit_entries' => AuditLog::where('simulation_run_id', $this->run->id)->count(),
        ];
    }

    // ---- Clock, sign-in and chance

    /** Set "now" to a minute of the given Manila day. */
    private function setNow(string $date, int $minuteOfDay): void
    {
        Carbon::setTestNow(Carbon::parse($date, $this->tz)->addMinutes($minuteOfDay)->utc());
    }

    /** Sign in as someone (so audit entries name them) or as nobody (the entry is "System"). */
    private function actAs(?User $user): void
    {
        $user ? Auth::setUser($user) : Auth::forgetUser();
    }

    private function float(): float
    {
        return $this->rng->getInt(0, 999999) / 1000000;
    }

    private function int(int $min, int $max): int
    {
        return $this->rng->getInt($min, $max);
    }

    private function chance(float $p): bool
    {
        return $this->float() < $p;
    }

    private function pick(array $items): mixed
    {
        return $items[$this->int(0, count($items) - 1)];
    }

    /** @param array<string|int, float|int> $weights */
    private function weighted(array $weights): string
    {
        $x = $this->float() * array_sum($weights);
        foreach ($weights as $key => $weight) {
            if (($x -= $weight) < 0) {
                return (string) $key;
            }
        }

        return (string) array_key_last($weights);
    }

    private function poisson(float $lambda): int
    {
        $limit = exp(-$lambda);
        $k = 0;
        $p = 1.0;
        do {
            $k++;
            $p *= $this->float();
        } while ($p > $limit);

        return $k - 1;
    }
}
