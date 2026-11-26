<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\BloodStock;
use App\Models\BloodUnit;
use App\Models\DonationDrive;
use App\Models\DonorProfile;
use App\Models\DriveDonation;
use App\Models\DriveSignup;
use App\Models\Organization;
use App\Models\OrganizationStaff;
use App\Models\SimulationRun;
use App\Models\StockAlert;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\DemandForecast;
use App\Support\Simulation\Simulator;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * bloodlink:simulate plays a made-up blood bank forward through the real code. These tests check that the
 * ledger still balances afterwards, that nothing real is touched, and that the world can be removed.
 */
class SimulationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The run writes sample documents for applicants; keep them out of the real storage folder.
        Storage::fake('local');
    }

    private function simulate(int $days = 30, int $seed = 7, bool $onMap = false): void
    {
        $options = ['--days' => $days, '--seed' => $seed, '--force' => true] + ($onMap ? ['--on-map' => true] : []);

        $this->artisan('bloodlink:simulate', $options)->assertSuccessful();
    }

    /** The organizations a run creates, as a query. */
    private function simOrganizations()
    {
        return Organization::whereIn('user_id', User::whereNotNull('simulation_run_id')->select('id'));
    }

    private function simBank(): Organization
    {
        return Organization::where('org_name', Simulator::ORG_NAME)->firstOrFail();
    }

    /** What a thirty-day run produces, as numbers that can be compared between two runs. */
    private function fingerprint(): array
    {
        return [
            'requests' => BloodRequest::orderBy('id')->get(['blood_type_needed', 'units_needed', 'status', 'priority_confirmed'])->toArray(),
            'bags' => BloodUnit::orderBy('id')->get(['blood_type', 'source', 'status', 'expires_at'])->toArray(),
            'movements' => StockMovement::orderBy('id')->get(['blood_type', 'type', 'change'])->toArray(),
        ];
    }

    public function test_a_run_builds_a_bank_with_history_and_the_ledger_balances(): void
    {
        $this->simulate();

        $org = $this->simBank();
        $this->assertSame('approved', $org->verification_status);
        $this->assertNull($org->latitude, 'a simulated bank stays off the maps');
        $this->assertSame(Simulator::CITY, $org->city);

        $this->assertGreaterThan(0, BloodRequest::where('organization_id', $org->id)->count());
        $this->assertGreaterThan(0, BloodUnit::where('organization_id', $org->id)->count());
        $this->assertGreaterThan(0, DriveDonation::count());
        $this->assertGreaterThan(0, BloodRequest::where('status', 'fulfilled')->count(), 'some requests were issued bags');

        // The counter equals the available bags, and the movements add up to the counter: every bag came
        // in through an INTAKE and left through a DISPATCH, DISCARD or ADJUST.
        foreach (BloodStock::where('organization_id', $org->id)->get() as $stock) {
            $available = BloodUnit::where('organization_id', $org->id)->where('blood_type', $stock->blood_type)->where('status', 'available')->count();
            $moved = (int) StockMovement::where('organization_id', $org->id)->where('blood_type', $stock->blood_type)->sum('change');

            $this->assertSame($available, $stock->units_available, "{$stock->blood_type} counter equals available bags");
            $this->assertSame($available, $moved, "{$stock->blood_type} movements add up to the bags on hand");
        }

        // Bag numbers are never reused, and nothing available is past its date once the jobs have run.
        $this->assertSame(BloodUnit::count(), BloodUnit::distinct()->count('unit_number'));
        $this->assertSame(0, BloodUnit::where('status', 'available')->whereDate('expires_at', '<', now()->localDate()->toDateString())->count());

        // Every bag issued to a request is linked to it, and a fulfilled request has its bags.
        foreach (BloodRequest::where('status', 'fulfilled')->get() as $request) {
            $this->assertSame($request->units_needed, BloodUnit::where('dispatched_request_id', $request->id)->count());
        }

        $this->artisan('bloodlink:reconcile-stock')->assertSuccessful();
    }

    public function test_the_run_covers_the_requested_days_and_restores_the_clock(): void
    {
        $this->simulate(30);

        $run = SimulationRun::firstOrFail();
        $this->assertSame('completed', $run->status);
        $this->assertSame(30, $run->days);
        $this->assertSame(now()->localDate()->subDay()->toDateString(), $run->ends_on->toDateString());
        $this->assertSame(29, (int) $run->starts_on->diffInDays($run->ends_on));

        $this->assertFalse(Carbon::hasTestNow(), 'the real clock is back');
        $this->assertNull(auth()->user(), 'nobody is left signed in');

        // History is dated in the simulated past, not today.
        $this->assertTrue(BloodRequest::min('created_at') < now()->subDays(20));
        $this->assertTrue(BloodRequest::max('created_at') < now());
    }

    public function test_a_long_run_starts_on_the_first_of_a_month_and_a_short_one_does_not(): void
    {
        $end = Carbon::parse('2026-11-21');

        [$start, $days] = Simulator::window(1095, $end);
        $this->assertSame('2023-12-01', $start->toDateString());
        $this->assertSame(1087, $days, 'the length is counted again from the aligned start, both ends included');
        $this->assertSame(1086, (int) $start->diffInDays($end));

        // Already on the first: untouched.
        [$start, $days] = Simulator::window(21, Carbon::parse('2026-11-21'));
        $this->assertSame('2026-11-01', $start->toDateString());
        $this->assertSame(21, $days);

        // Short runs keep exactly the days asked for.
        [$start, $days] = Simulator::window(30, $end);
        $this->assertSame('2026-10-23', $start->toDateString());
        $this->assertSame(30, $days);

        // Never more than asked for, and never shortened by more than a month.
        foreach ([60, 90, 200, 548, 1100] as $asked) {
            [, $days] = Simulator::window($asked, $end);
            $this->assertLessThanOrEqual($asked, $days);
            $this->assertGreaterThan($asked - 32, $days);
        }
    }

    public function test_the_world_has_organizations_of_every_kind_with_and_without_storage(): void
    {
        $this->simulate(45);

        $approved = $this->simOrganizations()->verified()->get();
        $this->assertEqualsCanonicalizing(['blood_bank', 'hospital', 'ngo', 'other'], $approved->pluck('org_type')->unique()->values()->all());
        $this->assertGreaterThanOrEqual(3, $approved->where('has_blood_storage', true)->count());
        $this->assertGreaterThanOrEqual(3, $approved->where('has_blood_storage', false)->count());
        $this->assertTrue($this->simOrganizations()->get()->every(fn ($o) => str_ends_with($o->org_name, '(not real)')), 'every one says it is not real');

        // With storage: stock, requests from members and their own team. Without: drives only.
        foreach ($approved->where('has_blood_storage', true) as $org) {
            $this->assertTrue($org->bloodUnits()->exists(), "{$org->org_name} holds bags");
            $this->assertTrue($org->bloodRequests()->exists(), "{$org->org_name} receives requests");
            $this->assertSame(2, OrganizationStaff::where('organization_id', $org->id)->count(), "{$org->org_name} has a manager and staff");
        }
        foreach ($approved->where('has_blood_storage', false) as $org) {
            $this->assertFalse($org->bloodUnits()->exists(), "{$org->org_name} holds no blood");
            $this->assertFalse($org->bloodRequests()->exists(), "{$org->org_name} gets no requests");
            $this->assertTrue($org->donationDrives()->whereDate('date', '>', now()->localDate()->toDateString())->exists(), "{$org->org_name} has a drive coming up");
        }

        // Those who only signed up: waiting, turned down or suspended, with nothing hanging off them.
        $others = $this->simOrganizations()->where('verification_status', '!=', 'approved')->get();
        $this->assertSame(['pending' => 2, 'rejected' => 1, 'suspended' => 1], $others->countBy('verification_status')->sortKeys()->all());
        foreach ($others as $org) {
            $this->assertFalse($org->bloodUnits()->exists() || $org->bloodRequests()->exists() || $org->donationDrives()->exists(), "{$org->org_name} has done nothing yet");
            Storage::disk('local')->assertExists($org->document_path);
        }
        $this->assertNotNull($others->firstWhere('verification_status', 'rejected')->rejection_note);
        $suspended = $others->firstWhere('verification_status', 'suspended');
        $this->assertNotNull($suspended->suspension_reason);
        $this->assertNotNull($suspended->suspended_at);

        // New members: donor cards waiting for an administrator, and people who have not made one.
        $members = User::whereNotNull('simulation_run_id')->whereDoesntHave('organization')->whereNotIn('id', OrganizationStaff::select('user_id'));
        $pending = DonorProfile::whereIn('user_id', (clone $members)->select('id'))->where('verification_status', 'pending')->get();
        $this->assertNotEmpty($pending);
        foreach ($pending as $card) {
            Storage::disk('local')->assertExists($card->id_document_path);
        }
        $this->assertTrue((clone $members)->whereDoesntHave('donorProfile')->exists());

        // Every account has its own name.
        $this->assertSame(User::count(), User::distinct()->count('name'));

        $this->artisan('bloodlink:reconcile-stock')->assertSuccessful();
    }

    public function test_drives_differ_and_more_people_keep_joining(): void
    {
        $this->simulate(90);

        $today = now()->localDate()->toDateString();
        $drives = DonationDrive::with('bloodTypes')->withCount('activeSignups')->get();

        $this->assertGreaterThanOrEqual(5, $drives->pluck('title')->unique()->count());
        $this->assertGreaterThanOrEqual(3, $drives->map(fn ($d) => $d->start_time.'-'.$d->end_time)->unique()->count());
        foreach ($drives as $drive) {
            $this->assertNotEmpty($drive->description);
            $this->assertNotEmpty($drive->address);
            $this->assertNotEmpty($drive->contact_name);
            $this->assertNotEmpty($drive->contact_phone);
            if ($drive->max_signups !== null) {
                $this->assertLessThanOrEqual($drive->max_signups, $drive->active_signups_count, "{$drive->title} is not over its limit");
            }
        }
        $this->assertTrue($drives->contains(fn ($d) => $d->donor_notes !== null), 'some tell donors something extra');
        $this->assertTrue($drives->contains(fn ($d) => $d->max_signups !== null), 'some have limited places');
        $this->assertTrue($drives->contains(fn ($d) => $d->bloodTypes->isNotEmpty()), 'some ask for particular blood types');

        // Now and then one is called off before its day, and nothing is logged for it.
        $cancelled = $drives->where('status', 'cancelled');
        $this->assertNotEmpty($cancelled);
        $this->assertSame(0, DriveDonation::whereIn('drive_id', $cancelled->pluck('id'))->count());

        // Every approved organization has drives still ahead, with people signed up, and the first blood
        // bank has one the day after the run is built (a demo prepared the evening before has a drive "today").
        $ahead = $drives->filter(fn ($d) => $d->status === 'upcoming' && $d->date->toDateString() > $today);
        foreach ($this->simOrganizations()->verified()->get() as $org) {
            $theirs = $ahead->where('organization_id', $org->id);
            $this->assertNotEmpty($theirs, "{$org->org_name} has a drive coming up");
            $this->assertGreaterThan(0, $theirs->sum('active_signups_count'), "{$org->org_name} has people signed up");
        }
        $tomorrow = now()->localDate()->addDay()->toDateString();
        $this->assertTrue($ahead->where('organization_id', $this->simBank()->id)->contains(fn ($d) => $d->date->toDateString() === $tomorrow));

        // People keep registering through the run, and some of them go on to sign up.
        $joined = User::where('email', 'like', 'sim.member%')->get();
        $this->assertGreaterThanOrEqual(40, $joined->count());
        $this->assertGreaterThanOrEqual(20, $joined->map(fn ($u) => $u->created_at->toDateString())->unique()->count(), 'on many different days');
        $this->assertTrue(DriveSignup::whereIn('user_id', $joined->pluck('id'))->exists());

        $this->artisan('bloodlink:reconcile-stock')->assertSuccessful();
    }

    public function test_open_stock_alerts_are_recent_ones(): void
    {
        $this->simulate(90);

        $this->assertGreaterThan(0, StockAlert::whereNotNull('resolved_at')->count());
        $this->assertSame(0, StockAlert::open()->where('created_at', '<', now()->subDays(30))->count(), 'staff restock a type that stays short, so no alert is left open for months');

        // Only in the last month: restocking all through a run left about half of those bags to expire.
        $restocks = StockMovement::where('reference', 'Transfer from Simulated Regional Blood Center');
        $this->assertTrue((clone $restocks)->exists());
        $this->assertSame(0, (clone $restocks)->where('created_at', '<', now()->subDays(32))->count());
    }

    public function test_the_simulated_world_goes_on_the_maps_only_when_asked(): void
    {
        $this->simulate(30);
        $this->assertSame(0, $this->simOrganizations()->whereNotNull('latitude')->count());
        $this->assertSame(0, DonationDrive::whereNotNull('latitude')->count());

        $this->artisan('bloodlink:simulate', ['--remove' => true, '--force' => true])->assertSuccessful();

        $this->simulate(30, 7, onMap: true);
        $this->assertSame(0, $this->simOrganizations()->whereNull('latitude')->count());
        $this->assertSame(0, DonationDrive::whereNull('latitude')->count());
    }

    public function test_a_second_run_is_refused_until_the_first_is_removed(): void
    {
        $this->simulate();

        $this->artisan('bloodlink:simulate', ['--days' => 10, '--force' => true])->assertFailed();
        $this->assertSame(1, SimulationRun::count());
    }

    public function test_the_same_seed_gives_the_same_world(): void
    {
        $this->simulate(20, 11);
        $first = $this->fingerprint();

        $this->artisan('bloodlink:simulate', ['--remove' => true, '--force' => true])->assertSuccessful();

        $this->simulate(20, 11);
        $this->assertEquals($first, $this->fingerprint());
    }

    public function test_it_touches_nothing_real_and_sends_nothing_out(): void
    {
        // A real administrator, member and organization in the same database.
        $admin = User::factory()->create(['role' => 'admin', 'email' => 'real.admin@example.com']);
        // A real donor in the demo city, so a bank or donor matched by city would be noticed.
        $member = User::factory()->create(['city' => 'Davao City', 'email' => 'real.member@example.com']);
        DonorProfile::create(['user_id' => $member->id, 'blood_type' => 'O+', 'is_available' => true, 'verification_status' => 'approved']);
        $realOrgUser = User::factory()->create();
        $realOrg = Organization::create(['user_id' => $realOrgUser->id, 'org_name' => 'Real Hospital', 'org_type' => 'hospital', 'verification_status' => 'approved', 'city' => 'Davao City']);

        $before = [
            'users' => User::count(),
            'audit' => AuditLog::count(),
            'notifications' => DB::table('notifications')->count(),
        ];

        $sent = 0;
        Event::listen(MessageSent::class, function () use (&$sent) {
            $sent++;
        });
        $this->simulate();

        // Nobody real was notified or emailed, and the real bank has no stock or requests from the run.
        $this->assertSame(0, DB::table('notifications')->whereIn('notifiable_id', [$admin->id, $member->id, $realOrgUser->id])->count());
        $this->assertSame(0, $sent, 'no email was sent');
        $this->assertSame(0, BloodUnit::where('organization_id', $realOrg->id)->count());
        $this->assertSame(0, BloodRequest::where('organization_id', $realOrg->id)->count());

        // Every account the run made is marked, and none of them is one of the real ones.
        $run = SimulationRun::firstOrFail();
        $this->assertSame(User::count() - $before['users'], User::where('simulation_run_id', $run->id)->count());
        $this->assertSame(0, User::whereIn('id', [$admin->id, $member->id, $realOrgUser->id])->whereNotNull('simulation_run_id')->count());

        // Simulated accounts never receive email, and the demand panel treats their requests as demo.
        $this->assertSame(0, User::where('simulation_run_id', $run->id)->where('email_notifications', true)->count());
        $this->assertSame(BloodRequest::count(), DemandForecast::demoRequests());
    }

    public function test_the_scheduled_jobs_run_only_on_the_simulated_world(): void
    {
        $today = now()->localDate();
        $daysAgo = fn (int $days) => $today->copy()->subDays($days)->toDateString();

        // A real bank and member with something due, on a day the run passes through, for every job.
        $owner = User::factory()->create();
        $org = Organization::create(['user_id' => $owner->id, 'org_name' => 'Real Hospital', 'org_type' => 'hospital', 'verification_status' => 'approved', 'city' => 'Davao City']);
        $member = User::factory()->create(['city' => 'Davao City']);
        $card = DonorProfile::create(['user_id' => $member->id, 'blood_type' => 'O+', 'is_available' => true, 'verification_status' => 'approved', 'last_donation_date' => $daysAgo(200)]);
        $drive = DonationDrive::create(['organization_id' => $org->id, 'title' => 'Real drive', 'city' => 'Davao City', 'date' => $daysAgo(10), 'status' => 'upcoming']);
        $signup = DriveSignup::create(['drive_id' => $drive->id, 'user_id' => $member->id, 'status' => 'signed_up']);
        $bag = fn (string $expires) => BloodUnit::create(['organization_id' => $org->id, 'blood_type' => 'O+', 'source' => 'walk_in', 'expires_at' => $expires, 'status' => 'available']);
        $expired = $bag($daysAgo(10));
        $expiring = $bag($today->copy()->addDays(2)->toDateString());
        // Without events, so the low counter raises no alert until a job looks at it.
        BloodStock::withoutEvents(fn () => BloodStock::create(['organization_id' => $org->id, 'blood_type' => 'O+', 'units_available' => 2]));
        $request = BloodRequest::create(['requester_id' => $member->id, 'organization_id' => $org->id, 'blood_type_needed' => 'O+', 'units_needed' => 1, 'hospital_location' => 'Somewhere', 'city' => 'Davao City', 'status' => 'open', 'priority_confirmed' => false, 'expires_at' => $daysAgo(10)]);

        $this->simulate(45);

        $this->assertSame('upcoming', $drive->fresh()->status);
        $this->assertNull($signup->fresh()->reminded_at);
        $this->assertSame('available', $expired->fresh()->status);
        $this->assertNull($expiring->fresh()->expiry_alerted_at);
        $this->assertSame('open', $request->fresh()->status);
        $this->assertNull($card->fresh()->eligibility_reminded_at);
        $this->assertSame(0, StockAlert::where('organization_id', $org->id)->count());
        $this->assertSame(0, StockMovement::where('organization_id', $org->id)->count());
        $this->assertSame(0, DB::table('notifications')->whereIn('notifiable_id', [$owner->id, $member->id])->count());

        // The same jobs still did their work for the simulated bank and its donors.
        $bank = $this->simBank();
        $bags = fn () => BloodUnit::where('organization_id', $bank->id);
        $this->assertSame(0, DonationDrive::where('organization_id', $bank->id)->whereDate('date', '<', $today->toDateString())->whereNotIn('status', ['completed', 'cancelled'])->count());
        $this->assertTrue($bags()->where('status', 'expired')->exists());
        $this->assertTrue($bags()->whereNotNull('expiry_alerted_at')->exists());
        $this->assertSame(0, BloodRequest::where('organization_id', $bank->id)->whereIn('status', ['open', 'awaiting_stock'])->whereDate('expires_at', '<', $today->toDateString())->count());
        $this->assertTrue(DonorProfile::whereIn('user_id', User::whereNotNull('simulation_run_id')->pluck('id'))->whereNotNull('eligibility_reminded_at')->exists());
    }

    public function test_remove_deletes_the_simulated_world_and_only_that(): void
    {
        $realUser = User::factory()->create(['email' => 'real.person@example.com']);
        $realOrgUser = User::factory()->create();
        $realOrg = Organization::create(['user_id' => $realOrgUser->id, 'org_name' => 'Real Hospital', 'org_type' => 'hospital', 'verification_status' => 'approved', 'city' => 'Davao City']);
        $realRequest = BloodRequest::create(['requester_id' => $realUser->id, 'organization_id' => $realOrg->id, 'blood_type_needed' => 'A+', 'units_needed' => 1, 'hospital_location' => 'Somewhere', 'city' => 'Davao City', 'status' => 'open', 'priority_confirmed' => false]);
        AuditLog::create(['admin_id' => $realUser->id, 'action' => 'Real action', 'description' => 'Real entry']);

        $before = [
            'users' => User::count(),
            'organizations' => Organization::count(),
            'requests' => BloodRequest::count(),
            'audit' => AuditLog::count(),
            'notifications' => DB::table('notifications')->count(),
        ];

        $this->simulate();
        $this->assertGreaterThan($before['users'], User::count());
        $this->assertGreaterThan($before['audit'], AuditLog::count());

        $this->artisan('bloodlink:simulate', ['--remove' => true, '--force' => true])->assertSuccessful();

        $this->assertSame($before['users'], User::count());
        $this->assertSame($before['organizations'], Organization::count());
        $this->assertSame($before['requests'], BloodRequest::count());
        $this->assertSame($before['audit'], AuditLog::count());
        $this->assertSame($before['notifications'], DB::table('notifications')->count());
        $this->assertSame(0, SimulationRun::count());
        foreach (['blood_units', 'stock_movements', 'blood_stock', 'donation_drives', 'drive_donations', 'drive_signups', 'donations', 'donor_profiles', 'stock_alerts', 'organization_staff'] as $table) {
            $this->assertSame(0, DB::table($table)->count(), "{$table} is empty again");
        }
        $this->assertTrue(BloodRequest::whereKey($realRequest->id)->exists());
        $this->assertSame([], Storage::disk('local')->allFiles(), 'the sample documents are gone');
    }

    public function test_the_simulation_runs_every_scheduled_command_and_nothing_the_server_does_not(): void
    {
        $scheduled = collect(app(Schedule::class)->events())
            ->map(fn ($event) => preg_match('/(bloodlink:[a-z-]+)/', $event->command, $m) ? $m[1] : null)
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        $simulated = array_keys(Simulator::JOBS);
        sort($simulated);

        $this->assertSame($scheduled, $simulated, 'Simulator::JOBS must match the scheduled commands in routes/console.php');
    }

    public function test_it_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('bloodlink:simulate', ['--days' => 5, '--force' => true])->assertFailed();
        $this->assertSame(0, SimulationRun::count());
    }
}
