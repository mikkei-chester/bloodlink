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
use App\Models\OrganizationStaff;
use App\Models\SimulationRun;
use App\Models\StockAlert;
use App\Models\User;
use App\Notifications\BloodRequestStatusUpdated;
use App\Notifications\DriveCancelled;
use App\Support\DonorAlerts;
use App\Support\Stock\DispatchBloodRequest;
use App\Support\Stock\DispatchResult;
use App\Support\Stock\LogDriveDonation;
use App\Support\Stock\RecordIntake;
use App\Support\StockStatus;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * DEMO DATA ONLY. Plays a made-up platform forward one day at a time, from `$days` days ago to
 * yesterday, so the stock page, the demand forecast, the alerts and the administrator's pages have
 * history without waiting months. `php artisan bloodlink:simulate` is the way in; this class is the
 * engine and Cast says who is in the world: organizations that keep blood, organizations without storage
 * that only run drives, applicants (waiting, rejected or suspended) and members.
 *
 * It does not fake rows. Every day it moves the clock (Carbon test-now) and then does what people and
 * the server would do, through the same code the website uses: the scheduled commands of
 * routes/console.php, DispatchBloodRequest, RecordIntake, LogDriveDonation, DonorAlerts and the stock
 * alerts, so the unit ledger, counters, movements, notifications and audit entries behave as in real use.
 * What lives in controllers is repeated here (signing up, posting a request and confirming its priority,
 * posting a drive, signing up for one, and an administrator's decision on an application); each is marked.
 *
 * What keeps it away from real data:
 *
 *  - its own organizations, staff, donors and requesters (sim.*@bloodlink.demo), in a city no real member
 *    has ("Simulation City"), so no real donor is ever matched or alerted;
 *  - every organization is named "(not real)" and stays off the maps unless asked (--on-map), so no real
 *    member is offered one to send a request to;
 *  - mail is sent to the array driver (nothing leaves the machine), the queue runs inline, and
 *    administrators are not alerted (they are real people) while it runs;
 *  - the scheduled commands are run with --simulated-only (see SimulatedWorld), because with the clock
 *    in the past they would otherwise act on every organization and donor;
 *  - the accounts and the audit entries carry the run's id (simulation_runs), so remove() deletes exactly
 *    those, what hangs off them and the sample documents.
 *
 * The numbers below (how many requests a day, which blood types, how many donors turn up) are working
 * assumptions to make a believable platform. They are not measured Philippine data, and the forecast
 * panel already says demo requests are not real demand.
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

    /**
     * Share of people by blood type, in percent. Sourced: Cabo & Yap-Dejeto (2020), "Frequency Distribution
     * of ABO and Rhesus (D) Blood Groups in Tacloban City, Philippines", Philippine Journal of Natural
     * Sciences 25: 41-58 (5,953 blood records from three health facilities, March 2014 to March 2015):
     * O 45.4, A 24.0, B 24.9, AB 5.7; Rh (D) positive 98.9, negative 1.1. The paper gives no ABO by Rh
     * table, so the eight types assume Rh is independent of ABO (O+ = 45.4 x 0.989, and so on).
     * One city, so a stand-in for the country, not a national figure.
     */
    private const POPULATION = ['O+' => 44.9, 'A+' => 23.7, 'B+' => 24.6, 'AB+' => 5.6, 'O-' => 0.5, 'A-' => 0.3, 'B-' => 0.3, 'AB-' => 0.1];

    /**
     * Share of requests by blood type. Working assumption: patients come from the same population as
     * donors, so requests follow POPULATION (no Philippine figure for requests by type was found).
     */
    private const DEMAND = self::POPULATION;

    private const DONORS = 80;

    private const REQUESTERS = 8;

    /** Staff restock types that stay short only in this many days at the end of a run (see restock()). */
    private const RESTOCK_DAYS = 30;

    private Randomizer $rng;

    private SimulationRun $run;

    private string $restockFrom;

    /** @var list<SimulatedSite> the approved organizations that have signed up so far */
    private array $sites = [];

    /** @var array<string, list<Closure>> date => the sign-ups and administrator decisions of that day */
    private array $arrivals = [];

    /** @var array<int, array{user: User, type: string, propensity: float, last: ?string}> keyed by user id */
    private array $donors = [];

    /** @var list<User> */
    private array $requesters = [];

    /** @var array<string, list<array{0: int, 1: int}>> date => [drive id, user id] sign-ups that happen that day */
    private array $signupPlan = [];

    /** @var array<int, array<int, bool>> drive id => user id => will turn up */
    private array $turnsUp = [];

    /** @var array<string, list<array{0: SimulatedSite, 1: int}>> date => drives called off that day */
    private array $cancellations = [];

    private string $lastDay;

    private int $driveCount = 0;

    private int $people = 0;

    private string $passwordHash;

    private string $tz;

    /** @var array<string, mixed> config values to put back when the run ends */
    private array $savedConfig = [];

    public function __construct(private int $seed, private int $days, private bool $onMap = false)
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
            $this->restockFrom = $end->copy()->subDays(self::RESTOCK_DAYS - 1)->toDateString();
            $this->lastDay = $end->toDateString();

            $this->setNow($start->toDateString(), 8 * 60);
            DB::transaction(fn () => $this->buildMembers($start->toDateString()));
            $this->planArrivals($start, $end);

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
            // today at the simulated organizations (a drive happening now, bags expiring) is up to date.
            // Still only those: mail goes nowhere here, so a real reminder would be lost.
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
     * Take away everything a simulation made and nothing else: the simulated accounts, their
     * organizations and all that hangs off them, their sample documents, and the audit entries written
     * during a run. Returns what was removed.
     *
     * @return array<string, int>
     */
    public static function remove(): array
    {
        $documents = [];

        $removed = DB::transaction(function () use (&$documents) {
            $userIds = User::whereNotNull('simulation_run_id')->pluck('id');
            $orgIds = Organization::whereIn('user_id', $userIds)->pluck('id');
            $documents = Organization::whereIn('id', $orgIds)->pluck('document_path')->filter()->values()->all();

            $removed = [
                'requests' => BloodRequest::where(fn ($q) => $q->whereIn('organization_id', $orgIds)->orWhereIn('requester_id', $userIds))->count(),
                'bags' => BloodUnit::whereIn('organization_id', $orgIds)->count(),
                'accounts' => $userIds->count(),
            ];

            // Requests and donations are kept by their own rules when an account or organization goes
            // (their link is set to null), so they are deleted first, explicitly.
            BloodRequest::where(fn ($q) => $q->whereIn('organization_id', $orgIds)->orWhereIn('requester_id', $userIds))->delete();
            Donation::where(fn ($q) => $q->whereIn('donor_id', $userIds)->orWhereIn('organization_id', $orgIds))->delete();
            DB::table('notifications')->where('notifiable_type', User::class)->whereIn('notifiable_id', $userIds)->delete();
            $removed['audit_entries'] = AuditLog::whereNotNull('simulation_run_id')->delete();

            // An organization takes its staff, bags, counters, movements, drives, sign-ups and alerts
            // with it. A member's donor card document goes when the account is deleted.
            Organization::whereIn('id', $orgIds)->delete();
            User::whereIn('id', $userIds)->get()->each->delete();
            SimulationRun::query()->delete();

            return $removed;
        });

        // The organizations went first, so their documents are deleted here, once the rows are gone.
        Storage::disk('local')->delete($documents);

        return $removed;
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

    // ---- Who is in it

    /** The requesters and donors, who are all members from the first day. */
    private function buildMembers(string $startDate): void
    {
        $this->passwordHash = Hash::make(self::PASSWORD);

        foreach (range(1, self::REQUESTERS) as $n) {
            $this->requesters[] = $this->makeUser($this->nextName(), "sim.requester{$n}@bloodlink.demo");
        }

        foreach (range(1, self::DONORS) as $n) {
            $user = $this->makeUser($this->nextName(), "sim.donor{$n}@bloodlink.demo");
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

        AuditLog::system('Simulation Started', 'A run of '.$this->days." day(s), seed {$this->seed}, with ".(self::REQUESTERS + self::DONORS).' members to begin with.');
    }

    /** Put each organization and each late member on the day they sign up. */
    private function planArrivals(Carbon $start, Carbon $end): void
    {
        $first = $start->toDateString();
        $daysBeforeEnd = fn (int $days) => max($first, $end->copy()->subDays($days)->toDateString());
        $on = function (string $date, Closure $what) {
            $this->arrivals[$date][] = $what;
        };

        foreach (Cast::ORGANIZATIONS as $key => $plan) {
            if (isset($plan['joins'])) {
                $joins = $start->copy()->addDays((int) floor($plan['joins'] * ($this->days - 1)))->toDateString();
                $on($joins, fn () => $this->organizationSignsUp($key, $plan, $joins));

                if ($plan['status'] === 'suspended') {
                    $on(max($joins, $daysBeforeEnd($plan['daysAgo'])), fn () => $this->decide($key, 'suspended', $plan['reason']));
                }

                continue;
            }

            $signsUp = $daysBeforeEnd($plan['daysAgo']);
            $on($signsUp, fn () => $this->organizationSignsUp($key, $plan, $signsUp));

            if ($plan['status'] === 'rejected') {
                $decided = min($end->toDateString(), Carbon::parse($signsUp)->addDays(2)->toDateString());
                $on($decided, fn () => $this->decide($key, 'rejected', $plan['reason']));
            }
        }

        foreach (range(1, Cast::JOINERS) as $n) {
            $joins = $start->copy()->addDays(intdiv($n * ($this->days - 1), Cast::JOINERS + 1))->toDateString();
            $on($joins, fn () => $this->memberJoins($n));
        }

        foreach (Cast::NEWCOMERS as $i => $newcomer) {
            $on($daysBeforeEnd($newcomer['daysAgo']), fn () => $this->memberSignsUp($i + 1, $newcomer['card']));
        }
    }

    /**
     * An organization registers (repeats Auth\OrganizationRegisteredUserController::store, minus the form).
     * One that is to be approved is approved the same day and, with its staff, starts work.
     *
     * @param  array<string, mixed>  $plan
     */
    private function organizationSignsUp(string $key, array $plan, string $date): void
    {
        $owner = $this->makeUser($this->nextName(), "sim.{$key}@bloodlink.demo");
        $approved = $plan['status'] === 'approved' || $plan['status'] === 'suspended';
        $number = sprintf('(000) 555 %04d', 100 + $owner->id % 900);
        $facility = $plan['storage'] ? [
            'facility_name' => $plan['name'],
            'facility_address' => 'Simulated Street, '.self::CITY,
            'facility_type' => $plan['type'] === 'hospital' ? 'Hospital blood station' : 'Blood bank',
            'facility_contact' => $number,
            'facility_person' => $owner->name,
        ] : [];

        $this->actAs($owner);
        $org = Organization::create($facility + [
            'user_id' => $owner->id,
            'org_name' => $plan['name'],
            'org_type' => $plan['type'],
            'verification_status' => $approved ? 'approved' : 'pending',
            'verified_at' => $approved ? now() : null,
            'phone' => $number,
            'representative' => $owner->name,
            'position' => $plan['type'] === 'hospital' ? 'Hospital Administrator' : 'Program Coordinator',
            'city' => self::CITY,
            'has_blood_storage' => $plan['storage'],
            'description' => 'A made-up organization created by bloodlink:simulate. Nothing here is real.',
            'latitude' => $this->onMap ? $plan['at'][0] : null,
            'longitude' => $this->onMap ? $plan['at'][1] : null,
            'document_path' => SampleDocument::store('org-documents', $plan['name']),
        ]);
        AuditLog::record('Organization Registered', "{$org->org_name} registered and is awaiting verification.");

        if ($plan['status'] !== 'approved') {
            return;
        }

        $team = [$owner];

        if ($plan['storage']) {
            foreach (array_keys(OrganizationStaff::ROLES) as $role) {
                $person = $this->makeUser($this->nextName(), "sim.{$key}.{$role}@bloodlink.demo");
                OrganizationStaff::create(['organization_id' => $org->id, 'user_id' => $person->id, 'role' => $role, 'added_by' => $owner->id]);
                AuditLog::record('Staff Added', "Added {$person->name} to the staff as {$role}.");
                $team[] = $person;
            }
        }

        $site = new SimulatedSite($org, $team, $plan);
        // The drives still to come are posted a few days before the run ends, so people have signed up.
        $site->aheadOn = max($date, Carbon::parse($this->lastDay)->subDays(4)->toDateString());
        $this->sites[] = $site;

        if (! $site->storesBlood()) {
            return;
        }

        // Opening stock, so the first requests are not all held: a few bags of each type, by the usual rule.
        foreach (self::POPULATION as $type => $share) {
            app(RecordIntake::class)->handle($org, [
                'blood_type' => $type,
                'units' => max(1, (int) round($share / 5 * $site->size())),
                'source' => 'walk_in',
                'walk_in_name' => 'Opening stock',
            ], $owner);
        }
        $site->nextDriveOn = $date;
    }

    /**
     * An administrator's decision on an organization. It repeats what Admin\OrganizationController
     * writes, but with no administrator signed in (they are real people), so no one is named.
     */
    private function decide(string $key, string $status, string $reason): void
    {
        $org = Organization::whereHas('user', fn ($q) => $q->where('email', "sim.{$key}@bloodlink.demo"))->firstOrFail();

        $org->forceFill($status === 'rejected'
            ? ['verification_status' => 'rejected', 'rejection_note' => $reason]
            : ['verification_status' => 'suspended', 'suspended_at' => now(), 'suspension_reason' => $reason]
        )->save();
    }

    /**
     * A member who registers part way through: most mean to give blood (some already with a donor card,
     * the rest get one with their first donation), some are there to ask for it, some just have an account.
     */
    private function memberJoins(int $n): void
    {
        $user = $this->makeUser($this->nextName(), "sim.member{$n}@bloodlink.demo");
        $kind = $this->weighted(['donor' => 70, 'requester' => 15, 'looking' => 15]);

        if ($kind === 'requester') {
            $this->requesters[] = $user;
        }
        if ($kind !== 'donor') {
            return;
        }

        $type = $this->weighted(self::POPULATION);
        if ($this->chance(0.4)) {
            DonorProfile::create(['user_id' => $user->id, 'blood_type' => $type, 'is_available' => true, 'verification_status' => 'approved', 'verified_at' => now()]);
        }
        $this->donors[$user->id] = ['user' => $user, 'type' => $type, 'propensity' => 0.1 + $this->float() * 0.4, 'last' => null];
    }

    /** A member who signed up near the end, some with a donor card still to be looked at. */
    private function memberSignsUp(int $n, ?string $card): void
    {
        $user = $this->makeUser($this->nextName(), "sim.newcomer{$n}@bloodlink.demo");

        if ($card === null) {
            return;
        }

        $this->actAs($user);
        DonorProfile::create([
            'user_id' => $user->id,
            'blood_type' => $this->weighted(self::POPULATION),
            'is_available' => true,
            'verification_status' => $card,
            'rejection_note' => $card === 'rejected' ? 'The photo of the ID is too blurred to read. Please upload a clearer one.' : null,
            'id_document_path' => SampleDocument::store('donor-documents', $user->name),
        ]);
        AuditLog::record('Donor Card Submitted', "{$user->name} submitted a donor card for verification.");
    }

    private function nextName(): string
    {
        return Cast::name($this->people++);
    }

    private function makeUser(string $name, string $email): User
    {
        return User::forceCreate([
            'name' => $name,
            'email' => $email,
            'password' => $this->passwordHash,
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

        // 07:00: whoever signs up today.
        foreach ($this->arrivals[$date] ?? [] as $arrival) {
            $this->setNow($date, 7 * 60);
            $this->actAs(null);
            $arrival();
        }

        // The rest of the day as a list of (minute, action), run in time order.
        $events = [[7 * 60 + 30, fn () => $this->memberSignups($date)]];

        foreach ($this->cancellations[$date] ?? [] as [$site, $driveId]) {
            $events[] = [8 * 60, fn () => $this->cancelDrive($site, $driveId)];
        }

        foreach ($this->sites as $site) {
            if ($site->nextDriveOn !== null && $site->nextDriveOn <= $date) {
                $events[] = [$this->int(8 * 60, 10 * 60), fn () => $this->postDrive($site, $date)];
            }
            if ($site->aheadOn === $date) {
                foreach ($site->plan['ahead'] as $days) {
                    $on = Carbon::parse($this->lastDay)->addDays($days)->toDateString();
                    $events[] = [$this->int(10 * 60, 11 * 60), fn () => $this->postDrive($site, $date, $on)];
                }
            }

            if (! $site->storesBlood()) {
                continue;
            }

            $events[] = [9 * 60, fn () => $this->staffRound($site, $date)];

            for ($i = $this->poisson($this->requestRate($date, $dayNumber) * $site->size()); $i > 0; $i--) {
                $events[] = [$this->int(8 * 60, 17 * 60), fn () => $this->postRequest($site, $date)];
            }

            for ($i = $this->poisson(0.2 * $site->size()); $i > 0; $i--) {
                $events[] = [$this->int(8 * 60, 17 * 60), fn () => $this->walkInIntake($site)];
            }
            if ($this->chance(0.06 * $site->size())) {
                $events[] = [$this->int(8 * 60, 17 * 60), fn () => $this->registeredIntake($site, $date)];
            }

            foreach (DonationDrive::where('organization_id', $site->org->id)->whereDate('date', $date)->where('status', '!=', 'cancelled')->get() as $drive) {
                $events[] = [10 * 60, fn () => $this->driveDay($site, $drive->id, $date)];
            }
        }

        usort($events, fn ($a, $b) => $a[0] <=> $b[0]);

        foreach ($events as [$minute, $action]) {
            $this->setNow($date, $minute);
            $action();
        }
    }

    /**
     * Requests a day at the first blood bank: a working assumption, a little lower at weekends, growing
     * about half over the run and swinging a little through the year. Others get their share of it.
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
    private function postRequest(SimulatedSite $site, string $date): void
    {
        $requester = $this->pick($this->requesters);
        $this->actAs($requester);

        // A hospital's patients are its own; a blood bank is asked from a hospital.
        $hospital = $site->org->org_type === 'hospital'
            ? $site->org->org_name
            : $this->pick([Cast::ORGANIZATIONS['hospital']['name'], Cast::ORGANIZATIONS['clinic']['name'], 'Simulated General Hospital']);

        $request = BloodRequest::create([
            'requester_id' => $requester->id,
            'organization_id' => $site->org->id,
            'blood_type_needed' => $this->weighted(self::DEMAND),
            'units_needed' => (int) $this->weighted(['1' => 45, '2' => 30, '3' => 15, '4' => 7, '6' => 3]),
            'hospital_location' => $hospital,
            'city' => self::CITY,
            'notes' => self::NOTE,
            'status' => 'open',
            'priority_confirmed' => false,
            'expires_at' => Carbon::parse($date)->addDays($this->int(3, 14)),
        ]);

        AuditLog::record('Request Posted', "Request #{$request->id} for {$request->units_needed} unit(s) of {$request->blood_type_needed} was posted.");
        DonorAlerts::forRequest($request);

        // Staff do not always look the same day.
        $site->reviewOn[$request->id] = Carbon::parse($date)->addDays((int) $this->weighted(['0' => 50, '1' => 35, '2' => 15]))->toDateString();
    }

    /**
     * A member signs up for a drive (repeats Member\DriveSignupController::store, minus the form).
     */
    private function memberSignups(string $date): void
    {
        foreach ($this->signupPlan[$date] ?? [] as [$driveId, $userId]) {
            $drive = DonationDrive::find($driveId);
            if (! $drive || ! $drive->signupsOpen()
                || ($drive->max_signups !== null && $drive->activeSignups()->count() >= $drive->max_signups)) {
                continue; // closed, called off or full, as a member's sign-up would be refused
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
     * Someone on the team reviews what has come in: confirms each request's priority (as
     * Organization\BloodRequestController::confirmPriority does), dispatches it, looks again at the ones
     * held for stock, and restocks a type that has stayed short.
     */
    private function staffRound(SimulatedSite $site, string $date): void
    {
        $staff = $this->pick($site->team);
        $this->actAs($staff);

        $open = BloodRequest::where('organization_id', $site->org->id)->where('status', 'open')->where('priority_confirmed', false)->orderBy('id')->get();
        foreach ($open as $request) {
            if (($site->reviewOn[$request->id] ?? $date) > $date) {
                continue;
            }

            $urgency = $request->suggestedPriority();
            $request->update(['confirmed_urgency' => $urgency, 'priority_confirmed' => true]);
            $request->requester?->notify(new BloodRequestStatusUpdated($request, 'priority_confirmed', $urgency));
            AuditLog::record('Priority Confirmed', "Request #{$request->id} ({$request->blood_type_needed}) set to {$urgency}.");

            $this->dispatch($site, $staff, $request, $date);
        }

        // Requests held for stock: staff look again once the bags are there, and now and then ask another
        // facility for a transfer after a couple of days (the usual real-life answer to a shortage).
        $held = BloodRequest::where('organization_id', $site->org->id)->where('status', 'awaiting_stock')->orderBy('id')->get();
        foreach ($held as $request) {
            $have = $this->bagsOnHand($site->org, $request->blood_type_needed, $date);

            if ($have < $request->units_needed
                && isset($site->heldSince[$request->id])
                && Carbon::parse($site->heldSince[$request->id])->diffInDays(Carbon::parse($date)) >= 2
                && $this->chance(0.35)) {
                $this->transferIn($site->org, $staff, $request->blood_type_needed, $request->units_needed - $have, 'Simulated Partner Hospital');
                $have = $this->bagsOnHand($site->org, $request->blood_type_needed, $date);
            }

            if ($have >= $request->units_needed) {
                $this->dispatch($site, $staff, $request, $date);
            }
        }

        $this->restock($site, $staff, $date);
    }

    /**
     * In the last month of a run, a type that stays short is brought back to a normal level by a transfer a
     * few days later. Without this a rare type, which donors seldom bring, ends the run still on the alert
     * it opened months before. Not earlier: bags nobody asks for would keep expiring all through the
     * history.
     */
    private function restock(SimulatedSite $site, User $staff, string $date): void
    {
        if ($date < $this->restockFrom) {
            return;
        }

        $alerts = StockAlert::open()->where('organization_id', $site->org->id)->orderBy('id')->get();

        foreach ($alerts as $alert) {
            $due = $site->restockOn[$alert->id] ??= Carbon::parse($date)->addDays($this->int(2, 12))->toDateString();
            if ($due > $date) {
                continue;
            }

            // The fewest bags that StockStatus calls normal at the recent rate of use.
            $dailyUse = (float) (StockStatus::dailyUse($site->org)[$alert->blood_type] ?? 0);
            $normal = 1;
            while (StockStatus::needsAttention(StockStatus::status($normal, $dailyUse)[0])) {
                $normal++;
            }

            $short = $normal - $this->bagsOnHand($site->org, $alert->blood_type, $date);
            if ($short > 0) {
                $this->transferIn($site->org, $staff, $alert->blood_type, $short, 'Simulated Regional Blood Center');
            }
        }
    }

    private function transferIn(Organization $org, User $staff, string $type, int $bags, string $from): void
    {
        app(RecordIntake::class)->handle($org, [
            'blood_type' => $type,
            'units' => $bags,
            'source' => 'transfer',
            'transfer_from' => $from,
        ], $staff);
    }

    private function dispatch(SimulatedSite $site, User $staff, BloodRequest $request, string $date): void
    {
        $result = app(DispatchBloodRequest::class)->handle($site->org, $request, $staff);

        if ($result->outcome === DispatchResult::AWAITING_STOCK) {
            $site->heldSince[$request->id] ??= $date;
        } else {
            unset($site->heldSince[$request->id]);
        }
    }

    private function bagsOnHand(Organization $org, string $type, string $date): int
    {
        return BloodUnit::where('organization_id', $org->id)
            ->where('blood_type', $type)
            ->where('status', 'available')
            ->whereDate('expires_at', '>=', $date)
            ->count();
    }

    /**
     * Staff post a drive (repeats Organization\DriveController::storeDrive), and members who could give
     * decide whether to sign up and whether they will turn up. $on is the date of one that is still to come
     * when the run ends; without it the date is a week or two out and the organization plans its next one.
     */
    private function postDrive(SimulatedSite $site, string $date, ?string $on = null): void
    {
        $staff = $this->pick($site->team);
        $this->actAs($staff);

        $daysAhead = $this->int(8, 14);
        $driveDate = $on ?? Carbon::parse($date)->addDays($daysAhead)->toDateString();
        $number = $this->driveCount++;
        $kind = Cast::DRIVES[$number % count(Cast::DRIVES)];

        $drive = DonationDrive::create([
            'organization_id' => $site->org->id,
            'title' => $kind['title'],
            'description' => $kind['about'].' Made-up drive, created by bloodlink:simulate.',
            'donor_notes' => $kind['notes'] ?? null,
            'city' => self::CITY,
            'address' => $kind['place'].', '.self::CITY,
            'contact_name' => $staff->name,
            'contact_phone' => $site->org->phone,
            // Spread around the organization, so the pins do not sit on top of each other.
            'latitude' => $this->onMap ? round($site->plan['at'][0] + 0.008 * cos($number), 7) : null,
            'longitude' => $this->onMap ? round($site->plan['at'][1] + 0.008 * sin($number), 7) : null,
            'date' => $driveDate,
            'start_time' => $kind['start'],
            'end_time' => $kind['end'],
            'max_signups' => $kind['limit'] ?? null,
            'status' => 'upcoming',
        ]);
        $drive->setBloodTypes($kind['types'] ?? []);

        AuditLog::record('Drive Posted', "Posted drive \"{$drive->title}\" in {$drive->city} on {$drive->date->format('M j, Y')}.");
        DonorAlerts::forDrive($drive->fresh());

        $this->planSignups($site, $drive, $date, $on !== null);

        if ($on !== null) {
            return;
        }

        // The first blood bank holds a drive every two to three weeks, smaller ones less often.
        $site->nextDriveOn = Carbon::parse($date)->addDays((int) round($this->int(14, 24) / max(0.5, $site->size())))->toDateString();

        // Now and then one is called off two days before (the third posted, and every tenth after it).
        $calledOff = Carbon::parse($driveDate)->subDays(2)->toDateString();
        if ($number % 10 === 2 && $calledOff <= $this->lastDay) {
            $this->cancellations[$calledOff][] = [$site, $drive->id];
        }
    }

    /**
     * Who will sign up for a drive, and on which day. For a drive in the history the number goes with the
     * organization's size and does not grow as more people register, so supply stays near demand. For one
     * still to come, a handful sign up before the run ends.
     */
    private function planSignups(SimulatedSite $site, DonationDrive $drive, string $date, bool $stillToCome): void
    {
        $lastAllowed = $drive->date->copy()->subMonths((int) config('blood.donation_interval_months'))->toDateString();
        $eligible = array_keys(array_filter($this->donors, fn ($d) => $d['last'] === null || $d['last'] <= $lastAllowed));

        if ($stillToCome) {
            $wanted = $site->storesBlood() ? $this->int(8, 18) : $this->int(4, 10);
            $signing = array_slice($this->rng->shuffleArray($eligible), 0, $wanted);
            $within = (int) floor(Carbon::parse($date)->diffInDays(Carbon::parse($this->lastDay)));
        } else {
            $draw = $site->size() * min(1, self::DONORS / max(1, count($this->donors)));
            $signing = array_values(array_filter($eligible, fn ($id) => $this->chance($this->donors[$id]['propensity'] * $draw)));
            $within = (int) floor(Carbon::parse($date)->diffInDays($drive->date)) - 1;
        }

        foreach ($signing as $id) {
            $day = Carbon::parse($date)->addDays($this->int(0, max(0, $within)))->toDateString();
            $this->signupPlan[$day][] = [$drive->id, $id];
            $this->turnsUp[$drive->id][$id] = $this->chance(0.72);
        }
    }

    /**
     * Staff call a drive off (repeats Organization\DriveController::updateDriveStatus), which tells
     * everyone who signed up.
     */
    private function cancelDrive(SimulatedSite $site, int $driveId): void
    {
        $this->actAs($this->pick($site->team));
        $drive = DonationDrive::find($driveId);
        $drive->update(['status' => 'cancelled']);

        AuditLog::record('Drive Status Updated', "Drive \"{$drive->title}\" set to cancelled.");
        $drive->activeSignups()->with('user')->get()->each(fn ($signup) => $signup->user?->notify(new DriveCancelled($drive)));
    }

    /**
     * The day of a drive: those who signed up and turn up give a bag; some are turned away at screening
     * (logged as not donating); walk-ins come too. One person is logged once per drive, a rule the drive
     * page enforces with validation, so it is kept here by only walking the sign-up list once.
     */
    private function driveDay(SimulatedSite $site, int $driveId, string $date): void
    {
        $staff = $this->pick($site->team);
        $this->actAs($staff);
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
            $result = $log->handle($site->org, $drive, ['blood_type' => $donor['type'], 'attended' => $fit, 'donor_id' => $userId], $staff);

            if ($result->logged() && $fit) {
                $this->donors[$userId]['last'] = $date;
            }
        }

        for ($i = $this->poisson(2.5 * max(0.5, $site->size())); $i > 0; $i--) {
            $this->setNow($date, min($minute += 2, 14 * 60));
            $log->handle($site->org, $drive, ['blood_type' => $this->weighted(self::POPULATION), 'attended' => true, 'walk_in_name' => 'Walk-in donor'], $staff);
        }
    }

    private function walkInIntake(SimulatedSite $site): void
    {
        $staff = $this->pick($site->team);
        $this->actAs($staff);
        app(RecordIntake::class)->handle($site->org, [
            'blood_type' => $this->weighted(self::POPULATION),
            'units' => 1,
            'source' => 'walk_in',
            'walk_in_name' => 'Walk-in donor',
        ], $staff);
    }

    /** A registered member gives at the facility itself (Record intake, "registered donor"). */
    private function registeredIntake(SimulatedSite $site, string $date): void
    {
        $lastAllowed = Carbon::parse($date)->subMonths((int) config('blood.donation_interval_months'))->toDateString();
        $eligible = array_keys(array_filter($this->donors, fn ($d) => $d['last'] === null || $d['last'] <= $lastAllowed));
        if ($eligible === []) {
            return;
        }

        $id = $this->pick($eligible);
        $staff = $this->pick($site->team);
        $this->actAs($staff);
        $result = app(RecordIntake::class)->handle($site->org, [
            'blood_type' => $this->donors[$id]['type'],
            'units' => 1,
            'source' => 'drive',
            'reference_id' => $id,
        ], $staff);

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
        $organizations = SimulatedWorld::organizations()->get(['id', 'verification_status']);
        $ids = $organizations->pluck('id');
        $requests = BloodRequest::whereIn('organization_id', $ids)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $bags = BloodUnit::whereIn('organization_id', $ids)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return [
            'organizations' => $organizations->countBy('verification_status')->all(),
            'accounts' => User::where('simulation_run_id', $this->run->id)->count(),
            'requests' => $requests->sum(),
            'requests_by_status' => $requests->all(),
            'bags_recorded' => $bags->sum(),
            'bags_by_status' => $bags->all(),
            'drives' => DonationDrive::whereIn('organization_id', $ids)->count(),
            'stock_alerts_opened' => StockAlert::whereIn('organization_id', $ids)->count(),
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
