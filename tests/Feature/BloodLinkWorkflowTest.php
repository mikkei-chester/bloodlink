<?php

namespace Tests\Feature;

use App\Http\Controllers\Organization\TraceController;
use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\BloodStock;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\DonationDrive;
use App\Models\DonorCall;
use App\Models\DonorProfile;
use App\Models\DriveDonation;
use App\Models\DriveSignup;
use App\Models\Organization;
use App\Models\OrganizationStaff;
use App\Models\Response;
use App\Models\StockAlert;
use App\Models\StockMovement;
use App\Models\User;
use App\Notifications\BloodRequestStatusUpdated;
use App\Notifications\DonationRecorded;
use App\Notifications\DonorEligibleAgain;
use App\Notifications\DonorOfferedHelp;
use App\Notifications\DonorsNeeded;
use App\Notifications\DriveCancelled;
use App\Notifications\DriveDonationRecorded;
use App\Notifications\DriveReminder;
use App\Notifications\LowStockAlert;
use App\Notifications\NewBloodRequest;
use App\Notifications\NewDriveNearby;
use App\Notifications\OrganizationVerificationUpdated;
use App\Notifications\RequestClosingSoon;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\ReviewWaiting;
use App\Notifications\StaffInvitation;
use App\Notifications\UnitsExpiringSoon;
use App\Support\Appearance;
use App\Support\BloodCompatibility;
use App\Support\DemandForecast;
use App\Support\DonorAlerts;
use App\Support\DriveBloodTypes as DriveBloodTypesSupport;
use App\Support\MemberNotificationLink;
use App\Support\NearbyFacilities;
use App\Support\Stock\DispatchBloodRequest;
use App\Support\Stock\DispatchResult;
use App\Support\Stock\DriveDonationResult;
use App\Support\Stock\IntakeResult;
use App\Support\Stock\LogDriveDonation;
use App\Support\Stock\RecordIntake;
use App\Support\StockAlerts;
use App\Support\StockStatus;
use App\Support\SystemHealth;
use App\Support\UserActivityFeed;
use App\Support\UserDonationHistory;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemandHistoryDemoSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Foundation\DevCommands;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class BloodLinkWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function organization(string $status = 'approved'): Organization
    {
        return Organization::create([
            'user_id' => User::factory()->create()->id,
            'org_name' => 'Test Blood Bank',
            'org_type' => 'blood_bank',
            'verification_status' => $status,
            'city' => 'Panabo City',
        ]);
    }

    private function donor(string $bloodType = 'O+', string $status = 'pending'): User
    {
        $user = User::factory()->create();

        DonorProfile::create([
            'user_id' => $user->id,
            'blood_type' => $bloodType,
            'verification_status' => $status,
            'is_available' => true,
        ]);

        return $user;
    }

    private function bloodRequest(Organization $org, array $attributes = []): BloodRequest
    {
        return BloodRequest::create($attributes + [
            'requester_id' => User::factory()->create()->id,
            'organization_id' => $org->id,
            'blood_type_needed' => 'O+',
            'units_needed' => 2,
            'hospital_location' => 'Rivera Hospital',
            'city' => 'Panabo City',
            'status' => 'open',
            'priority_confirmed' => false,
        ]);
    }

    private function stock(Organization $org, string $bloodType, int $units): void
    {
        for ($i = 0; $i < $units; $i++) {
            BloodUnit::create([
                'organization_id' => $org->id,
                'blood_type' => $bloodType,
                'source' => 'walk_in',
                'expires_at' => now()->addDays(30)->toDateString(),
                'status' => 'available',
            ]);
        }

        BloodStock::create(['organization_id' => $org->id, 'blood_type' => $bloodType, 'units_available' => $units]);
    }

    private function unitsAvailable(Organization $org, string $bloodType): int
    {
        return BloodUnit::where('organization_id', $org->id)
            ->where('blood_type', $bloodType)
            ->where('status', 'available')
            ->count();
    }

    private function counter(Organization $org, string $bloodType): int
    {
        return (int) BloodStock::where('organization_id', $org->id)->where('blood_type', $bloodType)->value('units_available');
    }

    // ---- Access control ----

    public function test_admin_pages_are_refused_to_non_admins(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin')->assertOk();
    }

    public function test_an_unapproved_organization_cannot_use_the_organization_portal(): void
    {
        $pending = $this->organization('pending');
        $this->actingAs($pending->user)->get('/organization/dashboard')->assertRedirect(route('organizations.show', $pending));
        $this->actingAs($this->organization('approved')->user)->get('/organization/dashboard')->assertOk();
    }

    public function test_a_donor_card_is_visible_only_to_its_owner_and_admins(): void
    {
        $donor = $this->donor();
        $url = '/donors/'.$donor->donorProfile->id;

        $this->get($url)->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs($donor)->get($url)->assertOk();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get($url)->assertOk();
    }

    public function test_the_last_admin_cannot_be_demoted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->patch("/admin/users/{$admin->id}/role", ['role' => 'requester']);

        $this->assertSame('admin', $admin->fresh()->role);
    }

    // ---- Account types: admin, organization account, member ----

    public function test_admin_and_organization_accounts_are_kept_out_of_the_member_pages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $org = $this->organization();
        $pending = $this->organization('pending');

        foreach (['/dashboard', '/open-requests', '/become-donor', '/my-requests', '/request-blood', '/donation-history', '/activity'] as $page) {
            $this->actingAs($admin)->get($page)->assertRedirect(route('admin.dashboard'));
            $this->actingAs($org->user)->get($page)->assertRedirect(route('organization.dashboard'));
        }

        $this->actingAs($pending->user)->get('/dashboard')->assertRedirect(route('organizations.show', $pending));
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk();
    }

    public function test_an_organization_account_cannot_post_a_request_or_submit_a_donor_card(): void
    {
        Storage::fake('local');
        $org = $this->organization();
        $other = $this->organization();

        $this->actingAs($org->user)->post('/my-requests', [
            'organization_id' => $other->id,
            'blood_type_needed' => 'A+',
            'units_needed' => 1,
            'hospital_location' => 'Rivera Hospital',
            'city' => 'Panabo City',
            'document' => UploadedFile::fake()->create('request.pdf', 20, 'application/pdf'),
        ])->assertRedirect(route('organization.dashboard'));

        $this->actingAs($org->user)->post('/become-donor', [
            'blood_type' => 'O+',
            'id_document' => UploadedFile::fake()->create('card.pdf', 20, 'application/pdf'),
        ])->assertRedirect(route('organization.dashboard'));

        $this->assertDatabaseCount('blood_requests', 0);
        $this->assertDatabaseCount('donor_profiles', 0);
    }

    public function test_a_sign_up_from_a_signed_in_browser_is_refused_with_a_notice_and_makes_no_account(): void
    {
        // Found 2026-12-05: a sign-up form left open in a tab, sent after signing in as another
        // account, landed silently on that account's dashboard, as if the sign-up had worked.
        $member = User::factory()->create(['email' => 'signed.in@example.com']);
        $org = $this->organization();
        $before = User::count();

        $this->actingAs($member)->post('/register', [
            'name' => 'Someone New',
            'email' => 'someone.new@example.com',
            'city' => 'Davao City',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'terms' => '1',
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHas('portal_notice', fn ($n) => str_contains($n, 'signed.in@example.com') && str_contains($n, 'sign out first'));
        $this->assertAuthenticatedAs($member);
        $this->get(route('dashboard'))->assertSee('no new account was made');

        // Step 1's email check answers so the form can say it, instead of treating it as "free".
        $this->actingAs($member)->postJson(route('register.check-email'), ['email' => 'someone.new@example.com'])
            ->assertStatus(409)
            ->assertJson(['signed_in' => true]);

        // Opening either sign-up page explains too; an organization account goes to its own portal.
        $this->actingAs($member)->get(route('register'))->assertRedirect(route('dashboard'))->assertSessionHas('portal_notice');
        $this->actingAs($org->user)->get(route('auth.registerOrganization'))->assertRedirect(route('organization.dashboard'))->assertSessionHas('portal_notice');

        // The organization form used to make the new account and switch the browser to it.
        $this->actingAs($member)->post(route('auth.registerOrganization'), [
            'name' => 'New Hospital',
            'account_email' => 'new.hospital@example.com',
        ])->assertRedirect(route('dashboard'))->assertSessionHas('portal_notice');
        $this->assertAuthenticatedAs($member);

        $this->assertSame($before, User::count());

        // Signed out, both sign-up pages still open.
        auth()->logout();
        $this->get(route('register'))->assertOk();
        $this->get(route('auth.registerOrganization'))->assertOk();
        $this->postJson(route('register.check-email'), ['email' => 'someone.new@example.com'])->assertOk()->assertJson(['available' => true]);
    }

    public function test_signing_in_on_the_wrong_tab_opens_the_accounts_own_portal_with_a_note(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $org = $this->organization();
        $pending = $this->organization('pending');
        $member = User::factory()->create();

        $signIn = function (User $user, ?string $portal) {
            auth()->logout();
            $this->flushSession();

            return $this->post('/login', array_filter(['email' => $user->email, 'password' => 'password', 'portal' => $portal]));
        };

        // The right tab: straight to the portal, no note.
        $signIn($admin, 'admin')->assertRedirect(route('admin.dashboard'))->assertSessionMissing('portal_notice');
        $signIn($org->user, 'organization')->assertRedirect(route('organization.dashboard'))->assertSessionMissing('portal_notice');
        $signIn($member, 'donor')->assertRedirect(route('dashboard'))->assertSessionMissing('portal_notice');
        $signIn($member, null)->assertRedirect(route('dashboard'))->assertSessionMissing('portal_notice');

        // The wrong tab: the account's own portal, with a note saying so.
        $signIn($admin, 'donor')->assertRedirect(route('admin.dashboard'))->assertSessionHas('portal_notice');
        $this->assertAuthenticatedAs($admin);
        $signIn($admin, 'organization')->assertRedirect(route('admin.dashboard'))->assertSessionHas('portal_notice');
        $signIn($org->user, 'donor')->assertRedirect(route('organization.dashboard'))->assertSessionHas('portal_notice');
        $signIn($org->user, 'admin')->assertRedirect(route('organization.dashboard'))->assertSessionHas('portal_notice');
        $signIn($pending->user, 'donor')->assertRedirect(route('organizations.show', $pending))->assertSessionHas('portal_notice');
        $signIn($member, 'organization')->assertRedirect(route('dashboard'))->assertSessionHas('portal_notice');
        $signIn($member, 'admin')->assertRedirect(route('dashboard'))->assertSessionHas('portal_notice');
        $this->assertAuthenticatedAs($member);
        $this->get(route('dashboard'))->assertSee('signed in to the donor and requester side');

        // A wrong password is still refused on any tab.
        auth()->logout();
        $this->post('/login', ['email' => $admin->email, 'password' => 'wrong', 'portal' => 'admin'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_sign_in_returns_to_the_page_asked_for_when_it_belongs_to_the_accounts_portal(): void
    {
        $org = $this->organization();
        $member = User::factory()->create();

        // A signed-out staff member scans a donor's check-in QR code, signs in, and lands on the check-in page.
        $checkIn = route('organization.checkin', 'ABC123');
        $this->get($checkIn)->assertRedirect(route('login'));
        $this->post('/login', ['email' => $org->user->email, 'password' => 'password', 'portal' => 'organization'])->assertRedirect($checkIn);

        // A member following a link to an organization page is sent to their own dashboard instead.
        auth()->logout();
        $this->flushSession();
        $this->get($checkIn)->assertRedirect(route('login'));
        $this->post('/login', ['email' => $member->email, 'password' => 'password', 'portal' => 'donor'])->assertRedirect(route('dashboard'));

        // A member page still opens for a member.
        auth()->logout();
        $this->flushSession();
        $this->get(route('ui.my-requests'))->assertRedirect(route('login'));
        $this->post('/login', ['email' => $member->email, 'password' => 'password', 'portal' => 'donor'])->assertRedirect(route('ui.my-requests'));
    }

    public function test_the_users_page_lists_account_types_not_the_stored_donor_or_requester_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Ada Admin']);
        $org = $this->organization();
        $org->user->update(['role' => 'donor', 'name' => 'Olive Org']); // a leftover value from older data
        $donor = $this->donor();
        $donor->update(['name' => 'Dina Donor']);
        User::factory()->create(['name' => 'Mel Member']);

        $names = fn (string $type) => collect($this->actingAs($admin)->get(route('admin.users.index', ['type' => $type]))
            ->assertOk()->viewData('users')->items())->pluck('name')->sort()->values()->all();

        $this->assertSame(['Olive Org'], $names('organization'));
        $this->assertSame(['Dina Donor'], $names('donor'));
        $this->assertSame(['Dina Donor', 'Mel Member'], $names('member'));
        $this->assertSame(['Ada Admin'], $names('admin'));

        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertDontSee('<th>Role</th>', false);

        // An organization account is offered no role at all.
        $this->actingAs($admin)->get(route('admin.users.show', $org->user))->assertOk()
            ->assertSee('This is an organization account')
            ->assertDontSee('Make administrator');
        $this->actingAs($admin)->patch("/admin/users/{$org->user->id}/role", ['role' => 'donor'])->assertSessionHasErrors('role');
    }

    public function test_only_a_plain_member_can_be_made_an_administrator(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $donor = $this->donor();
        $orgUser = $this->organization()->user;
        $member = User::factory()->create();

        $this->actingAs($admin)->patch("/admin/users/{$donor->id}/role", ['role' => 'admin']);
        $this->actingAs($admin)->patch("/admin/users/{$orgUser->id}/role", ['role' => 'admin']);
        $this->actingAs($admin)->patch("/admin/users/{$member->id}/role", ['role' => 'admin']);

        $this->assertNotSame('admin', $donor->fresh()->role);
        $this->assertNotSame('admin', $orgUser->fresh()->role);
        $this->assertSame('admin', $member->fresh()->role);

        $this->artisan('bloodlink:make-admin', ['email' => $donor->email])->assertFailed();
        $this->assertNotSame('admin', $donor->fresh()->role);
    }

    public function test_an_admin_or_organization_account_cannot_be_logged_as_a_donor(): void
    {
        $org = $this->organization();
        $admin = User::factory()->create(['role' => 'admin']);
        $drive = DonationDrive::create([
            'organization_id' => $org->id,
            'title' => 'Community Drive',
            'city' => 'Panabo City',
            'date' => now()->localDate()->toDateString(),
            'status' => 'ongoing',
        ]);

        foreach ([$admin, $this->organization()->user] as $notAMember) {
            $this->actingAs($org->user)->post("/organization/drives/{$drive->id}/donations", [
                'blood_type' => 'B+',
                'units_donated' => 1,
                'attended' => 1,
                'donor_id' => $notAMember->id,
            ])->assertSessionHasErrors('donor_id');
        }

        $this->assertDatabaseCount('drive_donations', 0);
        $this->assertDatabaseCount('donor_profiles', 0);

        $found = $this->actingAs($org->user)->getJson('/organization/donors/search?q='.urlencode($admin->name))->json();
        $this->assertNotContains($admin->id, array_column($found, 'id'));
    }

    public function test_account_settings_open_in_each_portal_and_the_last_admin_cannot_delete_themselves(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/profile')->assertOk()->assertSee('Audit Log');
        $this->actingAs($this->organization()->user)->get('/profile')->assertOk()->assertSee('Blood Stock');
        $this->actingAs(User::factory()->create())->get('/profile')->assertOk()->assertSee('Help a Request');

        $this->actingAs($admin)->delete('/profile', ['password' => 'password']);
        $this->assertNotNull($admin->fresh());
    }

    // ---- Posting a request ----

    public function test_a_request_can_be_posted_to_an_approved_organization(): void
    {
        Storage::fake('local');
        $org = $this->organization();
        $requester = User::factory()->create();

        $response = $this->actingAs($requester)->post('/my-requests', [
            'organization_id' => $org->id,
            'blood_type_needed' => 'A+',
            'units_needed' => 1,
            'hospital_location' => 'Rivera Hospital',
            'city' => 'Panabo City',
            'expires_at' => now()->addDays(3)->toDateString(),
            'document' => UploadedFile::fake()->create('request.pdf', 20, 'application/pdf'),
        ]);

        $response->assertRedirect(route('ui.my-requests'));
        $this->assertDatabaseHas('blood_requests', [
            'requester_id' => $requester->id, 'organization_id' => $org->id, 'status' => 'open',
            'urgency' => null, 'priority_confirmed' => false,
        ]);
    }

    public function test_a_request_cannot_be_posted_to_an_unapproved_organization(): void
    {
        Storage::fake('local');
        $org = $this->organization('pending');

        $this->actingAs(User::factory()->create())->post('/my-requests', [
            'organization_id' => $org->id,
            'blood_type_needed' => 'A+',
            'units_needed' => 1,
            'hospital_location' => 'Rivera Hospital',
            'city' => 'Panabo City',
            'document' => UploadedFile::fake()->create('request.pdf', 20, 'application/pdf'),
        ])->assertSessionHasErrors('organization_id');

        $this->assertDatabaseCount('blood_requests', 0);
    }

    public function test_requests_go_only_to_organizations_that_keep_blood(): void
    {
        Storage::fake('local');
        $make = fn (string $name, string $type, bool $storage = false) => tap($this->organization())->update([
            'org_name' => $name, 'org_type' => $type, 'has_blood_storage' => $storage, 'latitude' => 7.3, 'longitude' => 125.68,
        ]);
        $make('Plain Blood Bank', 'blood_bank');
        $make('Storing Hospital', 'hospital', true);
        // Recorded as having no storage, but it has kept stock before: still listed, even with none left.
        $this->stock($make('Stocked Charity', 'ngo'), 'O+', 0);
        $charity = $make('Drive Only Charity', 'ngo');
        $make('No Storage Clinic', 'hospital');
        $requester = User::factory()->create();

        $listed = $this->actingAs($requester)->get(route('ui.request-donation'))->assertOk()->viewData('organizations');

        $this->assertEqualsCanonicalizing(['Plain Blood Bank', 'Storing Hospital', 'Stocked Charity'], $listed->pluck('name')->all());

        // A form sent to one that is not listed is refused too.
        $this->actingAs($requester)->post('/my-requests', [
            'organization_id' => $charity->id,
            'blood_type_needed' => 'A+',
            'units_needed' => 1,
            'hospital_location' => 'Rivera Hospital',
            'city' => 'Panabo City',
            'document' => UploadedFile::fake()->create('request.pdf', 20, 'application/pdf'),
        ])->assertSessionHasErrors('organization_id');

        $this->assertDatabaseCount('blood_requests', 0);
    }

    // ---- Request priority, set by the blood bank ----

    public function test_a_request_has_no_priority_until_the_blood_bank_sets_one(): void
    {
        $org = $this->organization();
        $request = $this->bloodRequest($org, ['units_needed' => 1, 'expires_at' => now()->localDate()->addDays(1)]);

        $this->assertNull($request->effective_urgency);
        $this->assertSame('critical', $request->suggestedPriority());
        $this->assertSame('medium', $this->bloodRequest($org, ['units_needed' => 1, 'expires_at' => now()->localDate()->addDays(6)])->suggestedPriority());
        $this->assertSame('low', $this->bloodRequest($org, ['units_needed' => 1, 'expires_at' => now()->localDate()->addDays(20)])->suggestedPriority());

        $this->actingAs($org->user)->get("/organization/requests/{$request->id}")->assertOk()->assertSee('Not set');

        $this->actingAs($org->user)->post("/organization/requests/{$request->id}/priority", ['confirmed_urgency' => 'low']);
        $this->assertSame('low', $request->fresh()->effective_urgency);
    }

    public function test_open_requests_sort_by_set_priority_then_needed_by_date_then_age(): void
    {
        $org = $this->organization();
        $donor = $this->donor('O-', 'approved');
        $this->bloodRequest($org, ['hospital_location' => 'Unreviewed Later', 'expires_at' => now()->localDate()->addDays(9)]);
        $this->bloodRequest($org, ['hospital_location' => 'Unreviewed Sooner', 'expires_at' => now()->localDate()->addDays(3)]);
        $this->bloodRequest($org, ['hospital_location' => 'Reviewed Critical', 'expires_at' => now()->localDate()->addDays(10), 'priority_confirmed' => true, 'confirmed_urgency' => 'critical']);

        $order = $this->actingAs($donor)->get('/open-requests')->assertOk()->assertSee('Being reviewed')
            ->viewData('requests')->pluck('hospital_location')->all();

        $this->assertSame(['Reviewed Critical', 'Unreviewed Sooner', 'Unreviewed Later'], $order);
    }

    public function test_the_organization_can_list_requests_whose_priority_is_not_set(): void
    {
        $org = $this->organization();
        $this->bloodRequest($org, ['hospital_location' => 'Needs Review']);
        $this->bloodRequest($org, ['hospital_location' => 'Already Set', 'priority_confirmed' => true, 'confirmed_urgency' => 'medium']);

        $unset = $this->actingAs($org->user)->get('/organization/requests?urgency=unset')->assertOk()->viewData('requests');
        $this->assertSame(['Needs Review'], collect($unset->items())->pluck('hospital_location')->all());

        $medium = $this->actingAs($org->user)->get('/organization/requests?urgency=medium')->viewData('requests');
        $this->assertSame(['Already Set'], collect($medium->items())->pluck('hospital_location')->all());
    }

    // ---- Demand forecast ----

    public function test_demand_is_grouped_by_period_and_status_and_forecast_from_three_complete_periods(): void
    {
        $org = $this->organization();
        $now = CarbonImmutable::parse('2026-10-14 10:00', config('app.display_timezone'));
        $posted = fn (string $date, int $units, string $status, string $type = 'O+') => $this->bloodRequest($org, [
            'units_needed' => $units, 'status' => $status, 'blood_type_needed' => $type,
        ])->forceFill(['created_at' => CarbonImmutable::parse($date, config('app.display_timezone'))->utc()])->save();

        $posted('2026-07-10 09:00', 2, 'fulfilled');
        $posted('2026-07-20 09:00', 3, 'expired', 'A+');
        $posted('2026-08-05 09:00', 4, 'fulfilled');
        $posted('2026-09-30 23:30', 6, 'awaiting_stock'); // late on the 30th in Manila is still September
        $posted('2026-10-02 09:00', 5, 'open');

        $month = DemandForecast::all($org, $now)['month'];

        $this->assertSame('Oct 2026', $month['current']);
        $this->assertSame([5, 4, 6, 5], array_slice($month['totals'], -4));
        $this->assertSame([2, 4, 0, 0], array_slice($month['series']['fulfilled'], -4));
        $this->assertSame(6, $month['series']['awaiting_stock'][10]);
        $this->assertSame(3, $month['series']['expired'][8]);
        $this->assertSame(5.0, $month['forecast']);        // (5 + 4 + 6) / 3
        $this->assertSame('Nov 2026', $month['forecastLabel']);
        $this->assertSame(4.0, $month['forecastByType']['O+']); // (2 + 4 + 6) / 3
        $this->assertSame(1.0, $month['forecastByType']['A+']);

        // Only one complete quarter since the first request: not enough for a forecast.
        $quarter = DemandForecast::all($org, $now)['quarter'];
        $this->assertSame(1, $quarter['completePeriods']);
        $this->assertNull($quarter['forecast']);
        $this->assertNull($quarter['forecastByType']);

        // Another organization's requests are not counted.
        $this->assertSame(0, array_sum(DemandForecast::all($this->organization(), $now)['month']['totals']));
    }

    public function test_the_dashboards_show_the_demand_forecast(): void
    {
        $org = $this->organization();
        $this->bloodRequest($org);

        $this->actingAs($org->user)->get('/organization/dashboard')->assertOk()
            ->assertSee('Blood demand and forecast')
            ->assertSee('Not enough data for a forecast yet');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Requests sent to every organization.');
    }

    public function test_the_forecast_is_tested_on_past_periods_against_repeating_the_last_one(): void
    {
        $org = $this->organization();
        $now = CarbonImmutable::parse('2026-10-14 10:00', config('app.display_timezone'));

        // March to September alternate 3 and 6 bags.
        foreach (['03' => 3, '04' => 6, '05' => 3, '06' => 6, '07' => 3, '08' => 6, '09' => 3] as $month => $units) {
            $this->bloodRequest($org, ['units_needed' => $units, 'status' => 'fulfilled'])
                ->forceFill(['created_at' => CarbonImmutable::parse("2026-{$month}-10 09:00", config('app.display_timezone'))->utc()])->save();
        }

        $forecast = DemandForecast::all($org, $now);

        // June to September each have three months before them: every average is off by 2, the last month by 3.
        $this->assertSame(['tests' => 4, 'error' => 2.0, 'naiveError' => 3.0], $forecast['month']['accuracy']);
        // Three complete quarters, none with three before it: nothing to test yet.
        $this->assertNull($forecast['quarter']['accuracy']);

        // Next month expects (3 + 6 + 3) / 3 = 4 bags of O+ against 1 on hand.
        $outlook = DemandForecast::outlook($org, collect(['O+' => 1]), $now);
        $this->assertSame('Nov 2026', $outlook['label']);
        $this->assertSame(['expected' => 4.0, 'onHand' => 1, 'short' => 3.0], $outlook['types']['O+']);
        $this->assertSame(0.0, $outlook['types']['A+']['short']);

        $this->assertNull(DemandForecast::outlook($this->organization(), collect(), $now));
    }

    public function test_demo_requests_are_counted_and_flagged_on_the_forecast_and_outlook(): void
    {
        $org = $this->organization();
        $this->bloodRequest($org);
        $this->assertSame(0, DemandForecast::demoRequests($org));

        $this->bloodRequest($org, ['notes' => DemandHistoryDemoSeeder::NOTE]);
        $this->bloodRequest($org, ['requester_id' => User::factory()->create(['email' => 'someone@bloodlink.demo'])->id]);
        $this->bloodRequest($this->organization(), ['notes' => DemandHistoryDemoSeeder::NOTE]);

        $this->assertSame(2, DemandForecast::demoRequests($org));
        $this->assertSame(3, DemandForecast::demoRequests());

        $this->actingAs($org->user)->get('/organization/dashboard')->assertOk()
            ->assertSee('Includes 2 demo requests made up for testing. These numbers are not real demand.');
        $this->actingAs($org->user)->get(route('organization.stock.index'))->assertOk()
            ->assertSee('includes 2 demo requests made up for testing. Not real demand.', false);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Includes 3 demo requests');
    }

    public function test_the_stock_page_shows_the_advisory_outlook(): void
    {
        $org = $this->organization();

        $this->actingAs($org->user)->get(route('organization.stock.index'))->assertOk()
            ->assertSee('Not enough request history yet');

        // Three bags of O+ asked for in each of the last three months, one on hand.
        foreach ([1, 2, 3] as $monthsAgo) {
            $this->bloodRequest($org, ['units_needed' => 3, 'status' => 'fulfilled'])
                ->forceFill(['created_at' => now()->toDisplay()->startOfMonth()->subMonths($monthsAgo)->addDays(4)->utc()])->save();
        }
        $this->stock($org, 'O+', 1);

        $this->actingAs($org->user)->get(route('organization.stock.index'))->assertOk()
            ->assertSee('Advisory')
            ->assertSee('More bags may be asked for than you have of O+.')
            ->assertSee('Short by 2');
    }

    // ---- Automatic stock alerts ----

    public function test_a_stock_change_opens_one_alert_tells_staff_again_only_when_worse_and_closes_it(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $org = $this->organization();
        $this->stock($org, 'O+', 10);
        $stock = BloodStock::where('organization_id', $org->id)->where('blood_type', 'O+')->first();

        // No dispatch history, so the unit floors apply: under 5 is low, under 2 critical, 0 out of stock.
        $stock->decrement('units_available', 6); // 4: low
        $this->assertSame('low', StockAlert::open()->sole()->status);
        Notification::assertSentToTimes($org->user, LowStockAlert::class, 1);

        $stock->decrement('units_available', 1); // 3: still low, nobody is told again
        Notification::assertSentToTimes($org->user, LowStockAlert::class, 1);
        $this->assertSame(3, StockAlert::open()->sole()->units_on_hand);

        $stock->decrement('units_available', 2); // 1: critical
        Notification::assertSentToTimes($org->user, LowStockAlert::class, 2);
        Notification::assertNotSentTo($admin, LowStockAlert::class);

        $stock->decrement('units_available', 1); // 0: out of stock, administrators are told too
        Notification::assertSentToTimes($org->user, LowStockAlert::class, 3);
        Notification::assertSentToTimes($admin, LowStockAlert::class, 1);

        $stock->increment('units_available', 10); // back to normal
        $this->assertSame(0, StockAlert::open()->count());
        $this->assertSame(1, StockAlert::count());
        $this->assertNotNull(StockAlert::sole()->resolved_at);
        $this->assertTrue(AuditLog::where('action', 'Stock Alert Opened')->exists());
        $this->assertTrue(AuditLog::where('action', 'Stock Alert Resolved')->exists());
    }

    public function test_a_dispatch_that_leaves_stock_low_shows_an_alert_to_the_organization_and_admin(): void
    {
        $org = $this->organization();
        $request = $this->bloodRequest($org);
        $this->stock($org, 'O+', 3);

        $this->actingAs($org->user)->post("/organization/requests/{$request->id}/priority", ['confirmed_urgency' => 'critical']);
        $this->actingAs($org->user)->post("/organization/requests/{$request->id}/dispatch");

        $alert = StockAlert::open()->where('organization_id', $org->id)->sole();
        $this->assertSame('critical', $alert->status);
        $this->assertSame(1, $alert->units_on_hand);

        $this->actingAs($org->user)->get(route('organization.stock.index'))->assertOk()
            ->assertSee('Stock alerts')->assertSee('1 bag on hand');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Open stock alerts')->assertSee('Test Blood Bank');
    }

    public function test_intake_fills_in_the_expiry_from_the_collection_date_and_refuses_expired_bags(): void
    {
        $org = $this->organization();
        $today = now()->localDate();
        $shelf = (int) config('blood.shelf_life_days');
        $expiry = fn () => BloodUnit::where('organization_id', $org->id)->latest('id')->value('expires_at');

        // The form offers today and today + shelf life.
        $this->actingAs($org->user)->get(route('organization.stock.index'))->assertOk()
            ->assertSee('name="collected_on" id="intakeCollectedOn" value="'.$today->toDateString().'"', false)
            ->assertSee('value="'.$today->copy()->addDays($shelf)->toDateString().'"', false);

        // No dates at all (the quick-add buttons): today + shelf life.
        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'O+', 'units' => 1])->assertSessionHasNoErrors();
        $this->assertSame($today->copy()->addDays($shelf)->toDateString(), Carbon::parse($expiry())->toDateString());

        // Collected 10 days ago, no expiry typed: 10 days fewer left.
        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'O+', 'units' => 1, 'collected_on' => $today->copy()->subDays(10)->toDateString()])->assertSessionHasNoErrors();
        $this->assertSame($today->copy()->subDays(10)->addDays($shelf)->toDateString(), Carbon::parse($expiry())->toDateString());

        // Collected longer ago than the shelf life, or an expiry of today: refused, nothing added.
        $before = BloodUnit::count();
        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'O+', 'units' => 1, 'collected_on' => $today->copy()->subDays($shelf + 1)->toDateString()])->assertSessionHasErrors('expires_at');
        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'O+', 'units' => 1, 'expires_at' => $today->toDateString()])->assertSessionHasErrors('expires_at');
        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'O+', 'units' => 1, 'collected_on' => $today->copy()->addDay()->toDateString()])->assertSessionHasErrors('collected_on');
        $this->assertSame($before, BloodUnit::count());
    }

    public function test_intake_sources_record_the_walk_in_name_and_require_a_member_for_a_registered_donor(): void
    {
        $org = $this->organization();
        $member = User::factory()->create();
        $movement = fn () => StockMovement::where('organization_id', $org->id)->latest('id')->value('reference');

        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'O+', 'units' => 1, 'source' => 'walk_in', 'walk_in_name' => ' Maria Santos '])->assertSessionHasNoErrors();
        $this->assertSame('walk-in: Maria Santos', $movement());

        // A registered donor must be chosen, and must be a member.
        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'O+', 'units' => 1, 'source' => 'drive'])->assertSessionHasErrors('reference_id');
        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'O+', 'units' => 1, 'source' => 'drive', 'reference_id' => $org->user_id])->assertSessionHasErrors('reference_id');

        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'O+', 'units' => 1, 'source' => 'drive', 'reference_id' => $member->id])->assertSessionHasNoErrors();
        $this->assertSame($member->id, BloodUnit::latest('id')->value('donor_id'));
        $this->assertSame('registered donor', $movement());

        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'O+', 'units' => 1, 'source' => 'transfer', 'transfer_from' => ' Davao  Regional Blood Center '])->assertSessionHasNoErrors();
        $this->assertSame('Transfer from Davao Regional Blood Center', $movement());
        $this->assertNull(BloodUnit::latest('id')->value('donor_id'));
        $this->assertTrue(AuditLog::where('description', 'like', 'Added 1 bag(s) of O+ from a transfer from Davao Regional Blood Center%')->exists());
    }

    public function test_a_transfer_names_the_facility_and_no_longer_takes_a_number(): void
    {
        $org = $this->organization();
        $this->stock($org, 'O+', 2);
        $before = BloodUnit::count();

        // Intake: the facility is required, and the old numeric reference is refused.
        $this->actingAs($org->user)->post(route('organization.stock.intake'), ['blood_type' => 'O+', 'units' => 1, 'source' => 'transfer'])
            ->assertSessionHasErrors('transfer_from');
        $this->actingAs($org->user)->post(route('organization.stock.intake'), ['blood_type' => 'O+', 'units' => 1, 'source' => 'transfer', 'transfer_from' => 'X', 'reference_id' => 77])
            ->assertSessionHasErrors('reference_id');
        $this->assertSame($before, BloodUnit::count());

        // Dispatch: a transfer says where the bags went; other reasons do not ask.
        $this->actingAs($org->user)->post(route('organization.stock.dispatch'), ['blood_type' => 'O+', 'units' => 1, 'reason' => 'transfer'])
            ->assertSessionHasErrors('transfer_to');
        $this->assertSame(2, $this->counter($org, 'O+'));

        $this->actingAs($org->user)->post(route('organization.stock.dispatch'), ['blood_type' => 'O+', 'units' => 1, 'reason' => 'transfer', 'transfer_to' => 'Panabo Polymedic Hospital'])
            ->assertSessionHas('success');
        $this->assertSame(1, $this->counter($org, 'O+'));
        $this->assertSame('Transfer to Panabo Polymedic Hospital', StockMovement::where('organization_id', $org->id)->where('type', 'DISPATCH')->value('reference'));
        $this->assertTrue(AuditLog::where('description', 'like', '%Transfer to Panabo Polymedic Hospital%')->exists());
    }

    public function test_facility_search_offers_only_other_verified_facilities(): void
    {
        $org = $this->organization();
        $org->update(['org_name' => 'Panabo Blood Bank']);
        $verified = $this->organization();
        $verified->update(['org_name' => 'Panabo Regional Hospital']);
        $pending = $this->organization('pending');
        $pending->update(['org_name' => 'Panabo Pending Clinic']);

        $names = $this->actingAs($org->user)->getJson(route('organization.facilities.search', ['q' => 'Panabo']))
            ->assertOk()
            ->json('*.name');

        $this->assertSame(['Panabo Regional Hospital'], $names);
        $this->assertSame('Panabo Regional Hospital, Panabo City', $this->actingAs($org->user)->getJson(route('organization.facilities.search', ['q' => 'Regional']))->json('0.label'));
        $this->assertSame([], $this->actingAs($org->user)->getJson(route('organization.facilities.search', ['q' => 'P']))->json());
    }

    public function test_staff_see_stock_alerts_on_a_notifications_page_with_an_unread_badge(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $org = $this->organization();
        $other = $this->organization();
        $this->stock($org, 'O+', 10);

        // Low, then out of stock: the organization is told twice, the admin once.
        $stock = BloodStock::where('organization_id', $org->id)->where('blood_type', 'O+')->first();
        $stock->decrement('units_available', 6);
        $stock->decrement('units_available', 4);

        $badge = '<span class="nav-badge" aria-label="2 unread">2</span>';
        $this->actingAs($org->user)->get(route('organization.dashboard'))->assertOk()->assertSee($badge, false);

        $this->actingAs($org->user)->get(route('organization.notifications.index'))->assertOk()
            ->assertSee('O+ blood is out of stock at Test Blood Bank')
            ->assertSee('O+ blood is low at Test Blood Bank')
            ->assertSee('<span class="nl-new">New</span>', false)
            ->assertSee('href="'.route('organization.stock.index').'" title="Open the stock page"', false)   // the row is the link
            ->assertDontSee('>Open the stock page</a>', false);

        // Seen now: the badge is gone and the entries are no longer new.
        $this->actingAs($org->user)->get(route('organization.dashboard'))->assertDontSee($badge, false);
        $this->actingAs($org->user)->get(route('organization.notifications.index'))->assertDontSee('<span class="nl-new">New</span>', false);

        // Another organization sees none of it.
        $this->actingAs($other->user)->get(route('organization.notifications.index'))->assertOk()
            ->assertSee('No notifications yet')->assertDontSee('O+ blood is');

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee('<span class="nav-badge" aria-label="1 unread">1</span>', false);
        $this->actingAs($admin)->get(route('admin.notifications.index'))->assertOk()
            ->assertSee('O+ blood is out of stock at Test Blood Bank')
            ->assertSee('0 bags on hand.')
            ->assertDontSee('The organization decides whether to call donors.');   // not repeated on every row

        // Each portal's page is closed to the other account types.
        $this->actingAs($org->user)->get(route('admin.notifications.index'))->assertNotFound();
        $this->actingAs($admin)->get(route('organization.notifications.index'))->assertForbidden();
    }

    public function test_my_requests_shows_each_step_with_its_date(): void
    {
        $org = $this->organization();
        $requester = User::factory()->create();
        $request = $this->bloodRequest($org, ['requester_id' => $requester->id, 'units_needed' => 2]);
        $progress = fn () => collect($this->actingAs($requester)->get(route('ui.my-requests'))->assertOk()->viewData('requests'))
            ->firstWhere('id', $request->id)['progress'];

        $steps = $progress();
        $this->assertSame(['Sent to the blood bank', 'Priority confirmed', 'Bags released'], array_column($steps, 'label'));
        $this->assertSame(['done', 'current', 'todo'], array_column($steps, 'state'));
        $this->assertSame(now()->toDisplay()->format('M j, Y'), $steps[0]['date']);

        // Confirmed, then held for stock (none on hand), then stock arrives and it is dispatched.
        $this->actingAs($org->user)->post("/organization/requests/{$request->id}/priority", ['confirmed_urgency' => 'critical']);
        $this->actingAs($org->user)->post("/organization/requests/{$request->id}/dispatch");
        $this->assertSame('awaiting_stock', $request->fresh()->status);
        $steps = $progress();
        $this->assertSame(['Sent to the blood bank', 'Priority confirmed', 'Waiting for stock', 'Bags released'], array_column($steps, 'label'));
        $this->assertSame(['done', 'done', 'current', 'todo'], array_column($steps, 'state'));
        $this->assertNotNull($steps[1]['date']);

        $this->stock($org, 'O+', 2);
        $this->actingAs($org->user)->post("/organization/requests/{$request->id}/dispatch");
        $this->assertSame(['done', 'done', 'done', 'done'], array_column($progress(), 'state'));

        // dispatched_at is a date, so both exports show when a fulfilled request was dispatched.
        $dispatchedOn = $request->fresh()->dispatched_at->toDisplay()->format('Y-m-d');
        $this->assertStringContainsString($dispatchedOn, $this->actingAs($org->user)->get(route('organization.exports.requests'))->assertOk()->streamedContent());
        $this->assertStringContainsString($dispatchedOn, $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.exports.requests'))->assertOk()->streamedContent());

        // An expired request ends with a closed step, not with every step left undone.
        $expired = $this->bloodRequest($org, ['requester_id' => $requester->id, 'status' => 'expired']);
        $last = collect($this->actingAs($requester)->get(route('ui.my-requests'))->viewData('requests'))->firstWhere('id', $expired->id)['progress'];
        $this->assertSame(['Closed', 'closed'], [end($last)['label'], end($last)['state']]);
    }

    public function test_a_drive_can_be_added_to_a_calendar(): void
    {
        $org = $this->organization();
        $member = User::factory()->create();
        $drive = DonationDrive::create([
            'organization_id' => $org->id, 'title' => 'Plaza Drive', 'city' => 'Panabo City', 'address' => 'Town Plaza',
            'date' => '2026-12-05', 'start_time' => '09:00', 'end_time' => '15:00', 'status' => 'upcoming',
        ]);

        $ics = $this->actingAs($member)->get(route('ui.drives.calendar', $drive))->assertOk()
            ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')->getContent();
        $this->assertStringContainsString("SUMMARY:Blood donation: Plaza Drive\r\n", $ics);
        $this->assertStringContainsString("DTSTART:20261205T010000Z\r\n", $ics); // 9:00 AM in Manila
        $this->assertStringContainsString("DTEND:20261205T070000Z\r\n", $ics);
        $this->assertStringContainsString('LOCATION:Town Plaza\, Panabo City', $ics);

        // No start time: an all-day event.
        $drive->update(['start_time' => null, 'end_time' => null]);
        $ics = $this->actingAs($member)->get(route('ui.drives.calendar', $drive))->getContent();
        $this->assertStringContainsString("DTSTART;VALUE=DATE:20261205\r\nDTEND;VALUE=DATE:20261206\r\n", $ics);

        $this->actingAs($member)->get(route('ui.donationDriveDetails', $drive))->assertOk()
            ->assertSee('https://calendar.google.com/calendar/render?action=TEMPLATE', false)
            ->assertSee('dates=20261205%2F20261206', false)
            ->assertSee(route('ui.drives.calendar', $drive), false);
    }

    public function test_organizations_are_told_once_about_bags_that_expire_soon(): void
    {
        Notification::fake();
        $org = $this->organization();
        $bag = fn (string $type, int $days) => BloodUnit::create([
            'organization_id' => $org->id, 'blood_type' => $type, 'source' => 'walk_in',
            'expires_at' => now()->localDate()->addDays($days)->toDateString(), 'status' => 'available',
        ]);
        $bag('O+', 3);
        $bag('O+', 3);
        $bag('A+', (int) config('blood.expiring_soon_days'));
        $bag('B+', 20);   // outside the window
        $bag('AB+', -1);  // already expired: left to bloodlink:expire-units

        $this->artisan('bloodlink:expiring-alerts')->assertSuccessful()->expectsOutputToContain('3 bag(s) expiring soon; 1 organization(s) told.');
        Notification::assertSentToTimes($org->user, UnitsExpiringSoon::class, 1);
        Notification::assertSentTo($org->user, UnitsExpiringSoon::class, function ($n) use ($org) {
            $data = $n->toArray($org->user);

            return str_starts_with($data['title'], '3 bags at Test Blood Bank expire within') && str_starts_with($data['subtitle'], '1 A+, 2 O+.');
        });

        // The same bags are not mentioned again; a new one is.
        $this->artisan('bloodlink:expiring-alerts')->expectsOutputToContain('0 bag(s) expiring soon');
        $bag('O-', 2);
        $this->artisan('bloodlink:expiring-alerts')->expectsOutputToContain('1 bag(s) expiring soon; 1 organization(s) told.');
        Notification::assertSentToTimes($org->user, UnitsExpiringSoon::class, 2);
        $this->assertTrue(AuditLog::where('action', 'Expiry Alert')->where('by_system', true)->exists());
    }

    public function test_organizations_post_and_edit_the_details_donors_see_about_a_drive(): void
    {
        $org = $this->organization();
        $tomorrow = now()->localDate()->addDay()->toDateString();

        $this->actingAs($org->user)->post(route('organization.drives.store'), [
            'title' => 'Barangay Drive', 'city' => 'Panabo City', 'date' => $tomorrow,
            'address' => 'Barangay Hall, Rizal St.', 'contact_name' => 'Ana Cruz', 'contact_phone' => '0917 000 1111',
            'donor_notes' => 'Eat before coming.', 'blood_types' => ['O+', 'A-'],
        ])->assertSessionHasNoErrors();

        $drive = DonationDrive::where('title', 'Barangay Drive')->sole();
        $this->assertSame('Barangay Hall, Rizal St.', $drive->address);
        $this->assertEqualsCanonicalizing(['O+', 'A-'], $drive->bloodTypes->pluck('blood_type')->all());

        // Edit: change the types, then clear them.
        $this->actingAs($org->user)->patch(route('organization.drives.details', $drive), ['blood_types' => ['B+'], 'donor_notes' => 'Bring an ID.'])->assertSessionHasNoErrors();
        $this->assertSame(['B+'], $drive->fresh()->bloodTypes->pluck('blood_type')->all());
        $this->assertSame('Bring an ID.', $drive->fresh()->donor_notes);
        $this->actingAs($org->user)->patch(route('organization.drives.details', $drive), ['donor_notes' => 'Bring an ID.'])->assertSessionHasNoErrors();
        $this->assertSame(0, $drive->fresh()->bloodTypes()->count());
        $this->assertTrue(AuditLog::where('action', 'Drive Updated')->exists());

        $this->actingAs($org->user)->patch(route('organization.drives.details', $drive), ['blood_types' => ['Z+']])->assertSessionHasErrors('blood_types.0');
        $this->actingAs($this->organization()->user)->patch(route('organization.drives.details', $drive), ['donor_notes' => 'Hijack'])->assertForbidden();

        $this->actingAs($org->user)->get(route('organization.drives.show', $drive))->assertOk()->assertSee('Details donors see');

        // The types go with the drive.
        $drive->setBloodTypes(['O+']);
        $drive->delete();
        $this->assertSame(0, DB::table('drive_blood_types')->count());
    }

    public function test_the_drive_page_shows_needed_types_contact_and_the_organizers_notes(): void
    {
        $org = $this->organization();
        $member = User::factory()->create();
        $drive = DonationDrive::create([
            'organization_id' => $org->id, 'title' => 'Plaza Drive', 'city' => 'Panabo City', 'address' => 'Town Plaza',
            'contact_name' => 'Ana Cruz', 'contact_phone' => '0917 000 1111', 'donor_notes' => 'Parking behind the hall.',
            'date' => now()->localDate()->addDays(3)->toDateString(), 'status' => 'upcoming',
        ]);
        $page = fn () => $this->actingAs($member)->get(route('ui.donationDriveDetails', $drive))->assertOk();

        // No stock at all and no choice: every type is welcome.
        $page()->assertSee('All blood types are welcome.')
            ->assertSee('Town Plaza, Panabo City')
            ->assertSee('Ana Cruz · 0917 000 1111')
            ->assertSee('From the organizer:')
            ->assertSee('Parking behind the hall.');

        // Plenty of every type except O+ (low): O+ is needed, from stock.
        foreach (DriveBloodTypesSupport::ALL as $type) {
            $this->stock($org, $type, $type === 'O+' ? 3 : 20);
        }
        $page()->assertSee('<span class="fdd-tag">O+</span>', false)
            ->assertDontSee('<span class="fdd-tag">A+</span>', false)
            ->assertSee('Types the organizer is low on right now.');

        // The organizer's choice wins.
        $drive->setBloodTypes(['AB-']);
        $page()->assertSee('<span class="fdd-tag">AB-</span>', false)
            ->assertDontSee('<span class="fdd-tag">O+</span>', false)
            ->assertSee('Chosen by the organizer.');
    }

    public function test_reconcile_stock_reports_counters_that_drift_from_the_bags_and_fixes_them_on_request(): void
    {
        $org = $this->organization();
        $this->stock($org, 'O+', 3);
        $this->artisan('bloodlink:reconcile-stock')->assertSuccessful()->expectsOutputToContain('Every stock counter matches');

        // The counter says 5 but only 3 bags exist; 2 A+ bags have no counter at all.
        DB::table('blood_stock')->where('organization_id', $org->id)->where('blood_type', 'O+')->update(['units_available' => 5]);
        foreach ([1, 2] as $i) {
            BloodUnit::create(['organization_id' => $org->id, 'blood_type' => 'A+', 'source' => 'walk_in', 'expires_at' => now()->addDays(20)->toDateString(), 'status' => 'available']);
        }

        // Report only: nothing changes.
        $this->artisan('bloodlink:reconcile-stock')->assertFailed()->expectsOutputToContain('2 counter(s) do not match');
        $this->assertSame(5, $this->counter($org, 'O+'));

        $this->artisan('bloodlink:reconcile-stock', ['--fix' => true])->assertSuccessful()->expectsOutputToContain('2 counter(s) corrected');
        $this->assertSame(3, $this->counter($org, 'O+'));
        $this->assertSame(2, $this->counter($org, 'A+'));
        $this->assertSame(-2, (int) StockMovement::where('organization_id', $org->id)->where('blood_type', 'O+')->where('type', 'ADJUST')->value('change'));
        $this->assertTrue(AuditLog::where('action', 'Stock Reconciled')->where('by_system', true)->exists());

        $this->artisan('bloodlink:reconcile-stock')->assertSuccessful();
    }

    public function test_the_admin_trend_counts_bags_in_manila_months_and_leaves_out_transfers(): void
    {
        // Monday 16 November 2026, 09:00 in Manila: the six months shown are June to November.
        $this->travelTo(CarbonImmutable::parse('2026-11-16 09:00', 'Asia/Manila'));
        $org = $this->organization();
        $at = fn (string $manila) => CarbonImmutable::parse($manila, 'Asia/Manila')->utc();

        // 1 June 02:00 in Manila is still 31 May in UTC; it belongs to June, the oldest month shown.
        $request = $this->bloodRequest($org, ['units_needed' => 3]);
        $request->forceFill(['created_at' => $at('2026-06-01 02:00')])->save();
        $this->bloodRequest($org, ['units_needed' => 5])->forceFill(['created_at' => $at('2026-05-31 23:00')])->save();

        $movement = fn (int $change, ?string $reference, string $when) => StockMovement::create([
            'organization_id' => $org->id, 'blood_type' => 'O+', 'type' => 'INTAKE', 'change' => $change, 'reference' => $reference,
        ])->forceFill(['created_at' => $at($when)])->save();
        $movement(2, 'walk-in: Maria Santos', '2026-06-01 01:00');
        $movement(1, 'registered donor', '2026-06-15 10:00');
        $movement(4, 'Transfer from Davao Regional Blood Center', '2026-06-02 10:00');
        $movement(6, 'transfer #77', '2026-06-03 10:00');

        $charts = $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin')
            ->assertOk()
            ->assertSee('Bags requested and collected')
            ->viewData('charts');

        $this->assertSame('Jun 2026', $charts['trendLabels'][0]);
        $this->assertSame(3, $charts['requestTrend'][0]);       // bags, not 1 request; May's 5 is not shown
        $this->assertSame(3, $charts['donationTrend'][0]);      // 2 walk-in + 1 member; transfers left out
    }

    public function test_the_admin_dashboard_leaves_out_rejected_donor_cards_and_unapproved_stock_and_marks_demo_requests(): void
    {
        $approved = $this->organization();
        $rejected = $this->organization('rejected');
        $this->stock($approved, 'O+', 3);
        $this->stock($rejected, 'O+', 5);
        $this->donor('O+', 'approved');
        $this->donor('O+', 'rejected');
        $this->bloodRequest($approved, ['notes' => '[Demo history] made up']);

        $response = $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin')->assertOk();
        $charts = $response->viewData('charts');
        $stats = $response->viewData('stats');

        $this->assertSame(1, $charts['donorsByType']['O+']);
        $this->assertSame(1, $stats['donorCards']);
        $this->assertSame(3, $charts['stockByType']['O+']);
        $this->assertSame(3, $stats['unitsInStock']);
        $this->assertSame(1, $stats['orgsWithStock']);
        $response->assertSee('1 of them demo requests (not real demand)')->assertSee('Includes 1 demo request made up for testing');
    }

    public function test_received_this_week_starts_on_monday_in_manila(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-16 09:00', 'Asia/Manila'));
        $org = $this->organization();
        $intake = fn (int $change, string $manila) => StockMovement::create([
            'organization_id' => $org->id, 'blood_type' => 'O+', 'type' => 'INTAKE', 'change' => $change, 'reference' => 'walk in',
        ])->forceFill(['created_at' => CarbonImmutable::parse($manila, 'Asia/Manila')->utc()])->save();

        $intake(3, '2026-11-16 02:00');   // Monday early morning in Manila: Sunday in UTC
        $intake(5, '2026-11-15 23:00');   // Sunday night: last week

        $stats = $this->actingAs($org->user)->get(route('organization.stock.index'))->assertOk()->viewData('stats');
        $this->assertSame(3, $stats['unitsThisWeek']);
    }

    public function test_ux_fixes_on_the_pickers_the_count_page_and_forgot_password(): void
    {
        $org = $this->organization();
        $open = $this->bloodRequest($org);
        $held = $this->bloodRequest($org, ['status' => 'awaiting_stock']);
        $this->bloodRequest($org, ['status' => 'fulfilled']);

        // An empty request search lists the requests still waiting for bags (recognition over recall).
        $ids = $this->actingAs($org->user)->getJson(route('organization.requests.search', ['q' => '']))->assertOk()->json('*.id');
        $this->assertEqualsCanonicalizing([$open->id, $held->id], $ids);

        // Log dispatch asks about a BloodLink request before the form.
        $page = $this->actingAs($org->user)->get(route('organization.stock.index'))->getContent();
        $this->assertLessThan(strpos($page, 'Not a BloodLink request'), strpos($page, 'Is this for a BloodLink request?'));
        $this->assertStringContainsString('<label class="ob-label" for="dispatchBloodType">', $page);

        // The count page's button starts disabled, with a live count.
        $this->stock($org, 'O+', 2);
        $this->actingAs($org->user)->get(route('organization.stock.count', ['blood_type' => 'O+']))
            ->assertSee('id="countSubmit" disabled', false)
            ->assertSee('Tick the bags that are not on the shelf.');

        // Forgot password says how long the link lasts.
        auth()->logout();
        $this->post('/forgot-password', ['email' => 'nobody@example.test']);
        $this->get('/forgot-password')->assertSee('The link works for 60 minutes.');
    }

    public function test_donors_are_told_once_per_donation_when_they_can_donate_again(): void
    {
        Notification::fake();
        $months = (int) config('blood.donation_interval_months');
        $donorWith = function (array $profile) {
            $user = User::factory()->create();
            DonorProfile::create($profile + ['user_id' => $user->id, 'blood_type' => 'O+', 'verification_status' => 'approved', 'is_available' => true]);

            return $user;
        };

        $ready = $donorWith(['last_donation_date' => now()->localDate()->subMonths($months)->toDateString()]);
        $tooSoon = $donorWith(['last_donation_date' => now()->localDate()->subMonths($months)->addDay()->toDateString()]);
        $neverGave = $donorWith(['last_donation_date' => null]);
        $unavailable = $donorWith(['last_donation_date' => now()->localDate()->subYear()->toDateString(), 'is_available' => false]);
        $rejected = $donorWith(['last_donation_date' => now()->localDate()->subYear()->toDateString(), 'verification_status' => 'rejected']);

        $this->artisan('bloodlink:eligibility-reminders')->assertSuccessful()->expectsOutputToContain('1 donor(s)');
        $this->artisan('bloodlink:eligibility-reminders')->assertSuccessful()->expectsOutputToContain('0 donor(s)');

        Notification::assertSentToTimes($ready, DonorEligibleAgain::class, 1);
        foreach ([$tooSoon, $neverGave, $unavailable, $rejected] as $user) {
            Notification::assertNotSentTo($user, DonorEligibleAgain::class);
        }

        // After another donation, and once its waiting time is over, they are told again.
        $ready->donorProfile->update(['last_donation_date' => now()->localDate()->toDateString()]);
        $this->travel($months)->months();
        $this->travel(1)->days();
        $this->artisan('bloodlink:eligibility-reminders')->assertSuccessful();
        Notification::assertSentToTimes($ready, DonorEligibleAgain::class, 2);

        // The bell entry opens the drives page.
        $notification = new DatabaseNotification(['type' => DonorEligibleAgain::class, 'data' => []]);
        $this->assertSame(route('ui.findDonationDrive'), MemberNotificationLink::for($notification));
    }

    public function test_donors_can_pause_being_asked_and_a_donation_keeps_their_choice(): void
    {
        $donor = $this->donor('O+', 'approved');
        $profile = $donor->donorProfile;

        $this->actingAs($donor)->get(route('donors.show', $profile))->assertOk()->assertSee('Pause for now');
        $this->actingAs($donor)->post(route('donors.availability', $profile), ['is_available' => 0])->assertRedirect(route('donors.show', $profile));
        $this->assertFalse($profile->fresh()->is_available);
        $this->actingAs($donor)->get(route('donors.show', $profile))->assertSee('I can donate again');
        $this->assertTrue(AuditLog::where('action', 'Donor Availability Changed')->where('admin_id', $donor->id)->exists());

        // Someone else's card cannot be switched.
        $this->actingAs($this->donor('A+'))->post(route('donors.availability', $profile), ['is_available' => 1])->assertForbidden();
        $this->assertFalse($profile->fresh()->is_available);

        // Logging a donation at a drive keeps the donor's choice.
        $org = $this->organization();
        $drive = DonationDrive::create(['organization_id' => $org->id, 'title' => 'Drive', 'city' => 'Panabo City', 'date' => now()->localDate()->toDateString(), 'status' => 'ongoing']);
        $this->actingAs($org->user)->post("/organization/drives/{$drive->id}/donations", ['blood_type' => 'O+', 'attended' => 1, 'donor_id' => $donor->id]);
        $this->assertNotNull($profile->fresh()->last_donation_date);
        $this->assertFalse($profile->fresh()->is_available);
    }

    public function test_staff_trace_a_bag_and_look_back_from_a_donor(): void
    {
        $org = $this->organization();
        $other = $this->organization();
        $donor = $this->donor('O+', 'approved');

        // Two bags from the donor: one issued to a request, one still in stock.
        $request = $this->bloodRequest($org, ['units_needed' => 1, 'hospital_location' => 'Davao Doctors Hospital', 'status' => 'fulfilled', 'dispatched_at' => now()]);
        $issued = BloodUnit::create(['organization_id' => $org->id, 'blood_type' => 'O+', 'source' => 'drive', 'donor_id' => $donor->id, 'expires_at' => now()->addDays(30)->toDateString(), 'status' => 'used', 'dispatched_request_id' => $request->id]);
        $inStock = BloodUnit::create(['organization_id' => $org->id, 'blood_type' => 'O+', 'source' => 'drive', 'donor_id' => $donor->id, 'expires_at' => now()->addDays(30)->toDateString(), 'status' => 'available']);
        $theirs = BloodUnit::create(['organization_id' => $other->id, 'blood_type' => 'O+', 'source' => 'drive', 'donor_id' => $donor->id, 'expires_at' => now()->addDays(30)->toDateString(), 'status' => 'available']);

        // Forwards: one match opens the bag's history.
        $this->actingAs($org->user)->get(route('organization.stock.trace', ['bag' => $issued->unit_number]))
            ->assertOk()
            ->assertSee('id="bagHistory"', false)
            ->assertSee('Given by a registered member')
            ->assertSee('Issued to request #'.$request->id)
            ->assertSee('Davao Doctors Hospital');

        // Another organization's bag cannot be found or opened.
        $this->actingAs($org->user)->get(route('organization.stock.trace', ['bag' => $theirs->unit_number]))->assertSee('No bag of yours matches');
        $this->actingAs($org->user)->get(route('organization.stock.trace', ['unit' => $theirs->id]))->assertDontSee('id="bagHistory"', false);

        // Backwards: every bag of theirs at this organization, and a warning for the one still in stock.
        $this->actingAs($org->user)->get(route('organization.stock.trace', ['donor' => $donor->id]))
            ->assertOk()
            ->assertSee('2 bags given to you')
            ->assertSee($issued->unit_number)->assertSee($inStock->unit_number)->assertDontSee($theirs->unit_number)
            ->assertSee('1 of these is still in stock');
        $this->assertTrue(AuditLog::where('action', 'Donor Look-back')->where('admin_id', $org->user_id)->exists());

        // Only members can be looked back; the request page links each issued bag here.
        $this->actingAs($org->user)->get(route('organization.stock.trace', ['donor' => $other->user_id]))->assertNotFound();
        $this->actingAs($org->user)->get(route('organization.requests.show', $request))->assertSee(route('organization.stock.trace', ['unit' => $issued->id]), false);
    }

    public function test_donors_get_a_certificate_for_their_own_donations_only(): void
    {
        $org = $this->organization();
        $donor = $this->donor('B+', 'approved');
        $first = DonationDrive::create(['organization_id' => $org->id, 'title' => 'Barangay Drive', 'city' => 'Panabo City', 'date' => now()->localDate()->subMonths(6)->toDateString(), 'status' => 'completed']);
        $second = DonationDrive::create(['organization_id' => $org->id, 'title' => 'School Drive', 'city' => 'Panabo City', 'date' => now()->localDate()->subMonth()->toDateString(), 'status' => 'completed']);
        $older = DriveDonation::create(['drive_id' => $first->id, 'donor_id' => $donor->id, 'blood_type' => 'B+', 'units_donated' => 1, 'attended' => true]);
        $newer = DriveDonation::create(['drive_id' => $second->id, 'donor_id' => $donor->id, 'blood_type' => 'B+', 'units_donated' => 1, 'attended' => true]);

        $this->actingAs($donor)->get(route('ui.donation-history'))->assertOk()
            ->assertSee(str_replace('/', '\/', route('ui.donation-certificate', ['kind' => 'drive', 'id' => $newer->id])), false);

        $this->actingAs($donor)->get(route('ui.donation-certificate', ['kind' => 'drive', 'id' => $newer->id]))
            ->assertOk()
            ->assertSee($donor->name)
            ->assertSee('School Drive')
            ->assertSee('Your 2nd donation recorded on BloodLink')
            ->assertSee('Test Blood Bank');

        // Not theirs, or not a donation at all: not found.
        $this->actingAs($this->donor('A+'))->get(route('ui.donation-certificate', ['kind' => 'drive', 'id' => $older->id]))->assertNotFound();
        $this->actingAs($donor)->get(route('ui.donation-certificate', ['kind' => 'request', 'id' => $older->id]))->assertNotFound();
        $this->actingAs($donor)->get('/donation-history/other/1/certificate')->assertNotFound();
    }

    public function test_an_owner_adds_staff_who_sign_in_as_themselves(): void
    {
        Notification::fake();
        $org = $this->organization();
        $owner = $org->user;

        $this->actingAs($owner)->post(route('organization.staff.store'), ['name' => 'Rosa Reyes', 'email' => 'Rosa@Clinic.test', 'role' => 'staff'])
            ->assertRedirect(route('organization.staff.index'))->assertSessionHas('success');

        $rosa = User::where('email', 'rosa@clinic.test')->firstOrFail();
        Notification::assertSentTo($rosa, StaffInvitation::class);
        $this->assertSame('organization', $rosa->accountType());
        $this->assertSame($org->id, $rosa->organization->id);
        $this->assertSame('staff', $rosa->organizationRole());
        $this->assertFalse($rosa->canManageOrganization());

        // Staff work the organization's pages, not the member side; and their actions carry their name.
        $this->actingAs($rosa)->get(route('organization.stock.index'))->assertOk()->assertSee($org->org_name);
        $this->actingAs($rosa)->get('/dashboard')->assertRedirect();
        $this->actingAs($rosa)->post(route('organization.stock.intake'), ['blood_type' => 'O+', 'units' => 1, 'source' => 'walk_in']);
        $this->assertSame(1, $this->counter($org, 'O+'));
        $this->assertTrue(AuditLog::where('action', 'Stock Intake')->where('admin_id', $rosa->id)->exists());
        $this->actingAs($owner)->get(route('organization.audit.index'))->assertSee('Rosa Reyes')->assertSee('Stock Intake');

        // Only the owner and managers manage staff and settings.
        $this->actingAs($rosa)->post(route('organization.staff.store'), ['name' => 'X', 'email' => 'x@clinic.test', 'role' => 'staff'])->assertForbidden();
        $this->actingAs($rosa)->patch(route('organization.settings.update'), ['org_name' => 'Renamed'])->assertForbidden();
        $this->actingAs($rosa)->get(route('organization.settings.edit'))->assertOk()->assertSee('Only the owner and managers can change these details.');

        // An email that already has an account is refused (account types never mix).
        $member = User::factory()->create();
        $this->actingAs($owner)->post(route('organization.staff.store'), ['name' => 'M', 'email' => $member->email, 'role' => 'staff'])->assertSessionHasErrors('email');
    }

    public function test_the_staff_list_marks_someone_who_has_not_chosen_a_password_yet(): void
    {
        Notification::fake();
        $org = $this->organization();

        $this->actingAs($org->user)->post(route('organization.staff.store'), ['name' => 'Rosa Reyes', 'email' => 'rosa@clinic.test', 'role' => 'staff']);
        $this->actingAs($org->user)->get(route('organization.staff.index'))
            ->assertSee('Rosa Reyes')
            ->assertSee('Invited, has not chosen a password yet');

        // Choosing a password from the emailed link confirms the address, which is what the label reads.
        User::where('email', 'rosa@clinic.test')->firstOrFail()->markEmailAsVerified();
        $this->actingAs($org->user)->get(route('organization.staff.index'))
            ->assertDontSee('Invited, has not chosen a password yet');
    }

    public function test_staff_get_stock_alerts_and_removed_staff_are_signed_out_and_blocked(): void
    {
        Notification::fake();
        $org = $this->organization();
        $owner = $org->user;
        $this->actingAs($owner)->post(route('organization.staff.store'), ['name' => 'Manny Cruz', 'email' => 'manny@clinic.test', 'role' => 'manager']);
        $manny = User::where('email', 'manny@clinic.test')->firstOrFail();
        $staff = $manny->staffMembership;
        $this->assertTrue($manny->canManageOrganization());

        // The organization's messages reach everyone who works there.
        $this->stock($org, 'O+', 1);
        StockAlerts::check($org, 'O+');
        Notification::assertSentTo($owner, LowStockAlert::class);
        Notification::assertSentTo($manny, LowStockAlert::class);

        // Another organization cannot touch this staff row; nobody changes their own access.
        $other = $this->organization();
        $this->actingAs($other->user)->delete(route('organization.staff.destroy', $staff))->assertForbidden();
        $this->actingAs($manny)->delete(route('organization.staff.destroy', $staff))->assertForbidden();

        // Removing signs them out everywhere and blocks sign-in; their past actions keep their name.
        $manny->forceFill(['password' => Hash::make('Password123'), 'remember_token' => 'old-remember-token'])->save();
        AuditLog::create(['admin_id' => $manny->id, 'by_system' => false, 'action' => 'Stock Intake', 'description' => 'before removal']);
        DB::table('sessions')->insert(['id' => 'manny-phone', 'user_id' => $manny->id, 'ip_address' => '1.1.1.1', 'user_agent' => 't', 'payload' => '', 'last_activity' => now()->timestamp]);
        $this->actingAs($owner)->delete(route('organization.staff.destroy', $staff))->assertSessionHas('success');

        $this->assertNotNull($staff->fresh()->removed_at);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $manny->id)->count());
        $this->assertNotSame('old-remember-token', $manny->fresh()->remember_token);
        $this->assertTrue($manny->fresh()->isRemovedStaff());
        $this->assertNull($manny->fresh()->organization);
        $this->assertSame('organization', $manny->fresh()->accountType());   // never becomes a member
        $this->actingAs($manny->fresh())->get(route('organization.stock.index'))->assertForbidden();

        auth()->logout();
        $this->post('/login', ['email' => 'manny@clinic.test', 'password' => 'Password123', 'portal' => 'organization'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($owner)->get(route('organization.audit.index'))->assertSee('Manny Cruz')->assertSee('before removal');

        // Restoring gives access back.
        $this->actingAs($owner)->post(route('organization.staff.restore', $staff))->assertSessionHas('success');
        $this->assertSame($org->id, $manny->fresh()->organization->id);
    }

    public function test_the_invitation_email_links_to_choosing_a_password(): void
    {
        $org = $this->organization();
        $user = User::factory()->create(['name' => 'Rosa Reyes']);
        $mail = (new StaffInvitation($org, $org->user, 'tok123'))->toMail($user);

        $this->assertStringContainsString('Test Blood Bank', $mail->subject);
        $this->assertStringContainsString('tok123', $mail->actionUrl);
        $this->assertSame(['mail'], (new StaffInvitation($org, $org->user, 'tok123'))->via($user));
    }

    public function test_system_health_shows_when_background_work_has_stopped(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $statuses = fn () => collect(SystemHealth::checks())->pluck('status', 'key')->all();
        config(['queue.default' => 'database']);   // the app's queue; tests otherwise run jobs straight away
        Cache::forget(SystemHealth::SCHEDULER_KEY);

        // Never run yet: on a development machine that is normal; on a server it is worth a look, but not
        // an emergency, so there is no banner either way.
        $this->app['env'] = 'testing';
        $this->assertSame('ok', $statuses()['scheduler']);
        $this->app['env'] = 'production';
        $this->assertSame('warn', $statuses()['scheduler']);
        $this->app['env'] = 'testing';
        $this->actingAs($admin)->get('/admin')->assertOk()
            ->assertSee('System health')
            ->assertDontSee('id="healthBanner"', false);

        // Each scheduled job stamps its run; a recent run is fine.
        SystemHealth::markSchedulerRan();
        $this->assertSame('ok', $statuses()['scheduler']);
        $this->assertSame('ok', $statuses()['queue']);
        $this->assertSame('ok', $statuses()['failed']);

        // Three hours without a run, and a job waiting 20 minutes: both stopped, and the banner says so.
        Cache::forever(SystemHealth::SCHEDULER_KEY, now()->subHours(3)->timestamp);
        DB::table('jobs')->insert(['queue' => 'default', 'payload' => '{}', 'attempts' => 0, 'available_at' => now()->subMinutes(20)->timestamp, 'created_at' => now()->subMinutes(20)->timestamp]);
        DB::table('failed_jobs')->insert(['uuid' => (string) Str::uuid(), 'connection' => 'database', 'queue' => 'default', 'payload' => '{}', 'exception' => 'SMTP refused', 'failed_at' => now()->subDay()]);

        $this->assertSame(['scheduler' => 'bad', 'queue' => 'bad', 'failed' => 'warn'], array_intersect_key($statuses(), array_flip(['scheduler', 'queue', 'failed'])));
        $this->actingAs($admin)->get('/admin')->assertOk()
            ->assertSee('id="healthBanner"', false)
            ->assertSee('Background work has stopped: Hourly jobs and Emails and stock alerts');

        // A job that is only just in the queue is being sent, not stuck.
        DB::table('jobs')->delete();
        DB::table('jobs')->insert(['queue' => 'default', 'payload' => '{}', 'attempts' => 0, 'available_at' => now()->timestamp, 'created_at' => now()->timestamp]);
        $this->assertSame('ok', $statuses()['queue']);

        // Mail on the log driver is flagged on a server; a real mailer is not, and on a development machine
        // the log driver is the normal setup.
        config(['mail.default' => 'log']);
        $this->app['env'] = 'production';
        $this->assertSame('warn', $statuses()['mail']);
        $this->app['env'] = 'testing';
        $this->assertSame('ok', $statuses()['mail']);
        config(['mail.default' => 'smtp']);
        $this->assertSame('ok', $statuses()['mail']);
    }

    public function test_the_daily_jobs_run_hourly_and_composer_dev_starts_the_scheduler(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->mapWithKeys(fn ($event) => [trim(Str::after($event->command, 'artisan'), " '\"") => $event]);

        foreach (['bloodlink:update-drives' => 5, 'bloodlink:expire-units' => 10, 'bloodlink:expire-requests' => 15, 'bloodlink:check-stock' => 20, 'bloodlink:expiring-alerts' => 25] as $command => $minute) {
            $this->assertArrayHasKey($command, $events->all());
            $this->assertSame("{$minute} * * * *", $events[$command]->expression);
            $this->assertSame(config('app.display_timezone'), $events[$command]->timezone);
            $this->assertTrue($events[$command]->withoutOverlapping);

            // After each run it stamps the time for System health.
            Cache::forget(SystemHealth::SCHEDULER_KEY);
            $events[$command]->callAfterCallbacks($this->app);
            $this->assertNotNull(Cache::get(SystemHealth::SCHEDULER_KEY));
        }

        $devCommands = collect(DevCommands::commands())->pluck('command', 'name');
        $this->assertSame('php artisan schedule:work', $devCommands['scheduler'] ?? null);
    }

    public function test_the_hourly_jobs_change_nothing_when_run_again(): void
    {
        Notification::fake();
        $org = $this->organization();
        $this->stock($org, 'O+', 2);
        BloodUnit::where('organization_id', $org->id)->limit(1)->update(['expires_at' => now()->localDate()->subDay()->toDateString()]);
        $request = $this->bloodRequest($org, ['expires_at' => now()->localDate()->subDays(2)]);

        foreach (range(1, 2) as $run) {
            $this->artisan('bloodlink:expire-units')->assertSuccessful();
            $this->artisan('bloodlink:expire-requests')->assertSuccessful();
        }

        $this->assertSame(1, $this->counter($org, 'O+'));
        $this->assertSame(1, StockMovement::where('organization_id', $org->id)->where('type', 'DISCARD')->count());
        $this->assertSame('expired', $request->fresh()->status);
        Notification::assertSentToTimes($request->requester, BloodRequestStatusUpdated::class, 1);
    }

    public function test_staff_correct_a_count_by_taking_specific_bags_out_with_a_reason(): void
    {
        $org = $this->organization();
        $this->stock($org, 'O+', 4);
        $bags = BloodUnit::where('organization_id', $org->id)->orderBy('id')->get();

        $this->actingAs($org->user)->get(route('organization.stock.index'))->assertOk()->assertSee('Correct a count');
        $this->actingAs($org->user)->get(route('organization.stock.count', ['blood_type' => 'O+']))
            ->assertOk()
            ->assertSee($bags[0]->unit_number);

        $this->actingAs($org->user)->post(route('organization.stock.count.correct'), [
            'blood_type' => 'O+',
            'unit_ids' => [$bags[1]->id, $bags[2]->id],
            'reason' => 'damaged',
        ])->assertRedirect(route('organization.stock.count', ['blood_type' => 'O+']));

        // Bags, counter and movement move together; the removed bags are not counted as expired or wastage.
        $this->assertSame(2, $this->unitsAvailable($org, 'O+'));
        $this->assertSame(2, $this->counter($org, 'O+'));
        $this->assertSame(['removed', 'removed'], BloodUnit::whereIn('id', [$bags[1]->id, $bags[2]->id])->pluck('status')->all());
        $movement = StockMovement::where('organization_id', $org->id)->where('type', 'ADJUST')->sole();
        $this->assertSame(-2, (int) $movement->change);
        $this->assertSame($org->user->id, $movement->user_id);
        $this->assertStringContainsString('Damaged or leaking', $movement->reference);
        $this->assertStringContainsString($bags[1]->unit_number, $movement->reference);
        $this->assertSame('Corrected', $movement->label);
        $this->assertTrue(AuditLog::where('action', 'Stock Corrected')->where('admin_id', $org->user->id)->exists());

        // A bag already taken out cannot be taken out again, and nothing changes.
        $this->actingAs($org->user)->post(route('organization.stock.count.correct'), [
            'blood_type' => 'O+',
            'unit_ids' => [$bags[0]->id, $bags[1]->id],
            'reason' => 'missing',
        ])->assertSessionHas('error');
        $this->assertSame(2, $this->counter($org, 'O+'));

        // Other needs a note.
        $this->actingAs($org->user)->post(route('organization.stock.count.correct'), [
            'blood_type' => 'O+',
            'unit_ids' => [$bags[0]->id],
            'reason' => 'other',
        ])->assertSessionHasErrors('note');
        $this->assertSame(2, $this->unitsAvailable($org, 'O+'));
    }

    public function test_a_count_correction_cannot_touch_another_organizations_bags(): void
    {
        $org = $this->organization();
        $other = $this->organization();
        $this->stock($other, 'O+', 2);
        $theirs = BloodUnit::where('organization_id', $other->id)->first();

        $this->actingAs($org->user)->post(route('organization.stock.count.correct'), [
            'blood_type' => 'O+',
            'unit_ids' => [$theirs->id],
            'reason' => 'missing',
        ])->assertSessionHas('error');

        $this->assertSame('available', $theirs->fresh()->status);
        $this->assertSame(2, $this->counter($other, 'O+'));
        $this->assertFalse(StockMovement::where('type', 'ADJUST')->exists());

        $this->actingAs($org->user)->get(route('organization.stock.count', ['blood_type' => 'O+']))
            ->assertOk()
            ->assertDontSee($theirs->unit_number);
    }

    public function test_staff_fix_a_counter_that_drifted_from_the_bags(): void
    {
        $org = $this->organization();
        $this->stock($org, 'O+', 3);
        DB::table('blood_stock')->where('organization_id', $org->id)->where('blood_type', 'O+')->update(['units_available' => 5]);

        $this->actingAs($org->user)->get(route('organization.stock.index'))->assertSee('does not match the bags on record');
        $this->actingAs($org->user)->get(route('organization.stock.count', ['blood_type' => 'O+']))->assertSee('Counter says 5, 3 bags on record');

        $this->actingAs($org->user)->post(route('organization.stock.count.counter'), ['blood_type' => 'O+'])
            ->assertSessionHas('success');

        $this->assertSame(3, $this->counter($org, 'O+'));
        $movement = StockMovement::where('organization_id', $org->id)->where('type', 'ADJUST')->sole();
        $this->assertSame(-2, (int) $movement->change);
        $this->assertSame($org->user->id, $movement->user_id);
        $this->assertTrue(AuditLog::where('action', 'Stock Counter Corrected')->where('admin_id', $org->user->id)->exists());
        $this->actingAs($org->user)->get(route('organization.stock.index'))->assertDontSee('does not match the bags on record');

        // Already right: nothing is written.
        $this->actingAs($org->user)->post(route('organization.stock.count.counter'), ['blood_type' => 'O+']);
        $this->assertSame(1, StockMovement::where('organization_id', $org->id)->where('type', 'ADJUST')->count());
    }

    public function test_stock_page_dispatch_is_for_orders_outside_bloodlink_and_refuses_a_request_number(): void
    {
        $org = $this->organization();
        $this->stock($org, 'O+', 3);
        $request = $this->bloodRequest($org, ['priority_confirmed' => true, 'confirmed_urgency' => 'critical']);

        $this->actingAs($org->user)->get(route('organization.stock.index'))
            ->assertOk()
            ->assertSee('Is this for a BloodLink request?')
            ->assertDontSee('name="request_id"', false);

        $this->actingAs($org->user)->post(route('organization.stock.dispatch'), [
            'blood_type' => 'O+', 'units' => 1, 'reason' => 'hospital_order',
        ])->assertSessionHas('success');

        $this->assertSame(2, $this->counter($org, 'O+'));
        $this->assertSame(2, $this->unitsAvailable($org, 'O+'));
        $movement = StockMovement::where('organization_id', $org->id)->where('type', 'DISPATCH')->sole();
        $this->assertNull($movement->blood_request_id);
        $this->assertSame(0, BloodUnit::whereNotNull('dispatched_request_id')->count());

        // A request number sent anyway is refused: half a dispatch would leave the request open.
        $this->actingAs($org->user)->post(route('organization.stock.dispatch'), [
            'blood_type' => 'O+', 'units' => 2, 'reason' => 'hospital_order', 'request_id' => $request->id,
        ])->assertSessionHasErrors('request_id');

        $this->assertSame(2, $this->counter($org, 'O+'));
        $this->assertSame('open', $request->fresh()->status);
        $this->assertSame(0, BloodUnit::where('dispatched_request_id', $request->id)->count());
    }

    public function test_request_search_finds_only_this_organizations_requests_and_never_names_the_requester(): void
    {
        $org = $this->organization();
        $other = $this->organization();
        $open = $this->bloodRequest($org);
        $fulfilled = $this->bloodRequest($org, ['status' => 'fulfilled', 'blood_type_needed' => 'A+']);
        $theirs = $this->bloodRequest($other);
        $search = fn (string $q) => $this->actingAs($org->user)->getJson(route('organization.requests.search', ['q' => $q]))->assertOk();

        // By number, with or without "#".
        $this->assertSame([$open->id], $search('#'.$open->id)->json('*.id'));
        $this->assertSame([$open->id], $search((string) $open->id)->json('*.id'));

        // By hospital: open requests first, closed ones marked; another organization's never appear.
        $byHospital = $search('Rivera');
        $this->assertSame([$open->id, $fulfilled->id], $byHospital->json('*.id'));
        $this->assertSame([false, true], $byHospital->json('*.closed'));
        $this->assertSame([], $search('#'.$theirs->id)->json());

        // By blood type.
        $this->assertSame([$fulfilled->id], $search('a+')->json('*.id'));

        $this->assertStringNotContainsString($open->requester->name, $byHospital->getContent());
        $this->assertSame(route('organization.requests.show', $open), $byHospital->json('0.url'));
    }

    public function test_a_count_correction_that_leaves_a_type_low_opens_a_stock_alert(): void
    {
        $org = $this->organization();
        $this->stock($org, 'O+', 12);
        $ids = BloodUnit::where('organization_id', $org->id)->orderBy('id')->limit(10)->pluck('id')->all();

        $this->actingAs($org->user)->post(route('organization.stock.count.correct'), [
            'blood_type' => 'O+',
            'unit_ids' => $ids,
            'reason' => 'missing',
        ]);

        $this->assertSame(2, $this->counter($org, 'O+'));
        $this->assertTrue(StockAlert::open()->where('organization_id', $org->id)->where('blood_type', 'O+')->exists());
    }

    public function test_members_without_a_city_are_asked_to_add_one(): void
    {
        $donor = $this->donor('O+', 'approved');
        $donor->forceFill(['city' => null])->save();

        $this->actingAs($donor)->get('/dashboard')->assertOk()
            ->assertSee('id="cityMissing"', false)
            ->assertSee('so you get told when your blood type is needed nearby');

        $donor->forceFill(['city' => 'Panabo City'])->save();
        $this->actingAs($donor)->get('/dashboard')->assertOk()->assertDontSee('id="cityMissing"', false);
    }

    public function test_automatic_audit_entries_are_shown_as_system(): void
    {
        $org = $this->organization();
        $this->stock($org, 'O+', 10);

        // An alert opened straight after a signed-in person's stock change is still the system's doing.
        $this->actingAs($org->user);
        BloodStock::where('organization_id', $org->id)->where('blood_type', 'O+')->first()->decrement('units_available', 9);
        $opened = AuditLog::where('action', 'Stock Alert Opened')->sole();
        $this->assertTrue($opened->by_system);
        $this->assertNull($opened->admin_id);

        // With nobody signed in (scheduled jobs, the command line) record() marks it as system too.
        auth()->logout();
        AuditLog::record('Units Expired', 'Test entry.');
        $this->assertTrue(AuditLog::where('action', 'Units Expired')->sole()->by_system);

        // A person's entry is not, even after that person is deleted.
        $person = User::factory()->create();
        $this->actingAs($person);
        AuditLog::record('Stock Intake', 'By a person.');
        $person->delete();
        $byPerson = AuditLog::where('action', 'Stock Intake')->sole();
        $this->assertFalse($byPerson->by_system);
        $this->assertSame('Deleted account', $byPerson->actorName());

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.audit.index'))->assertOk()
            ->assertSee('<div class="by">System</div>', false)
            ->assertSee('<div class="by">Deleted account</div>', false);
    }

    public function test_admin_alerts_suggest_the_nearest_facilities_with_the_type_to_spare(): void
    {
        $short = $this->organization();
        $short->forceFill(['org_name' => 'Short Bank', 'latitude' => 7.30, 'longitude' => 125.68])->save();
        $near = $this->organization();
        $near->forceFill(['org_name' => 'Near Bank', 'latitude' => 7.31, 'longitude' => 125.68])->save();
        $far = $this->organization();
        $far->forceFill(['org_name' => 'Far Bank', 'latitude' => 7.07, 'longitude' => 125.61])->save();
        $alsoShort = $this->organization();
        $alsoShort->forceFill(['org_name' => 'Also Short Bank', 'latitude' => 7.30, 'longitude' => 125.685])->save();
        $unverified = $this->organization('pending');
        $unverified->forceFill(['org_name' => 'Pending Bank', 'latitude' => 7.30, 'longitude' => 125.68])->save();

        foreach ([[$short, 10], [$near, 20], [$far, 20], [$alsoShort, 10], [$unverified, 20]] as [$org, $bags]) {
            $this->stock($org, 'O+', $bags);
        }
        // Short Bank and Also Short Bank both fall to critical; only the healthy, verified banks are suggested.
        foreach ([$short, $alsoShort] as $org) {
            BloodStock::where('organization_id', $org->id)->where('blood_type', 'O+')->first()->decrement('units_available', 9);
        }

        $spare = NearbyFacilities::nearest($short, 'O+', 2, onlyWithoutAlert: true);
        $this->assertSame(['Near Bank', 'Far Bank'], array_column($spare, 'name'));
        $this->assertSame(['Also Short Bank', 'Near Bank'], array_column(NearbyFacilities::nearest($short, 'O+', 2), 'name'));

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Nearest with O+ to spare:')
            ->assertSee('<strong>Near Bank</strong>', false)
            ->assertDontSee('<strong>Pending Bank</strong>', false)
            // The export sits with the requests chart; the header's one primary action is the review queue.
            ->assertSee(route('admin.exports.requests'), false)
            ->assertDontSee('Export requests');
    }

    public function test_stock_alerts_still_work_when_redis_is_down(): void
    {
        // Redis set up for the pipeline but pointed at a port nothing listens on.
        config([
            'database.redis.client' => 'predis',
            'database.redis.default.port' => 6391, 'database.redis.default.timeout' => 0.2,
            'database.redis.cache.port' => 6391, 'database.redis.cache.timeout' => 0.2,
            'blood.stock_alerts.lock_stores' => ['redis', 'array'],
            'blood.stock_alerts.queue_connection' => 'failover',
            'queue.connections.failover.connections' => ['redis', 'sync'],
        ]);
        $this->app->forgetInstance('redis');
        Redis::clearResolvedInstances();

        $org = $this->organization();
        $this->stock($org, 'O+', 10);

        // The job cannot be pushed to Redis and runs on the next queue; its lock comes from the next store.
        BloodStock::where('organization_id', $org->id)->where('blood_type', 'O+')->first()->decrement('units_available', 9);

        $this->assertSame('critical', StockAlert::open()->where('organization_id', $org->id)->sole()->status);
    }

    public function test_the_daily_stock_check_catches_types_that_are_low_without_a_stock_change(): void
    {
        $org = $this->organization();
        $this->stock($org, 'A+', 1); // created, not changed: nothing triggered a check
        $this->stock($org, 'B+', 20);
        $this->assertSame(0, StockAlert::count());

        $this->artisan('bloodlink:check-stock')->assertSuccessful()
            ->expectsOutputToContain('2 blood type stock level(s) checked, 1 alert(s) open.');

        $this->assertSame('A+', StockAlert::open()->sole()->blood_type);

        // Running it again changes nothing.
        $this->artisan('bloodlink:check-stock')->assertSuccessful();
        $this->assertSame(1, StockAlert::count());
    }

    public function test_the_demand_export_writes_monthly_totals_without_personal_data(): void
    {
        $org = $this->organization();
        $requester = User::factory()->create(['name' => 'Private Person', 'email' => 'private.person@example.test']);
        $at = fn (int $monthsAgo) => now()->toDisplay()->startOfMonth()->subMonths($monthsAgo)->addDays(3)->utc();

        $this->bloodRequest($org, ['requester_id' => $requester->id, 'units_needed' => 3])->forceFill(['created_at' => $at(2)])->save();
        $this->bloodRequest($org, ['units_needed' => 2, 'notes' => DemandHistoryDemoSeeder::NOTE])->forceFill(['created_at' => $at(2)])->save();
        $this->bloodRequest($org, ['units_needed' => 4, 'blood_type_needed' => 'A+'])->forceFill(['created_at' => $at(0)])->save(); // this month: left out

        $path = 'storage/framework/testing/demand-export.csv';
        $this->artisan('bloodlink:export-demand', ['--path' => $path])->assertSuccessful()
            ->expectsOutputToContain('2 month(s) of demand written');

        $csv = file_get_contents(base_path($path));
        unlink(base_path($path));
        $twoAgo = now()->toDisplay()->startOfMonth()->subMonths(2)->format('Y-m');
        $lastMonth = now()->toDisplay()->startOfMonth()->subMonth()->format('Y-m');

        $this->assertStringStartsWith("month,blood_type,bags,demo_bags\n", $csv);
        $this->assertStringContainsString("{$twoAgo},O+,5,2\n", $csv);
        $this->assertStringContainsString("{$lastMonth},O+,0,0\n", $csv);
        $this->assertSame(1 + 2 * 8, substr_count($csv, "\n"));
        $this->assertStringNotContainsString('Private', $csv);
        $this->assertStringNotContainsString('@', $csv);
        $this->assertTrue(AuditLog::where('action', 'Demand Exported')->exists());
    }

    public function test_the_stock_page_projects_when_each_type_runs_out_at_the_recent_rate(): void
    {
        $org = $this->organization();
        $org->forceFill(['created_at' => now()->subDays(40)])->save();
        $this->stock($org, 'O+', 6);
        $this->stock($org, 'B+', 30);
        $this->stock($org, 'A+', 4);

        // 60 bags of O+ out over the last 30 days is 2 a day, so the 6 on hand last 3 days (low).
        // 30 bags of B+ out is 1 a day, so its 30 last 30 days (oversupply): no date shown for it.
        StockMovement::create(['organization_id' => $org->id, 'blood_type' => 'O+', 'type' => 'DISPATCH', 'change' => -60, 'reference' => 'Test']);
        StockMovement::create(['organization_id' => $org->id, 'blood_type' => 'B+', 'type' => 'DISPATCH', 'change' => -30, 'reference' => 'Test']);

        $status = StockStatus::forUnits(collect(['O+' => 6, 'B+' => 30, 'A+' => 4]), $org);
        $this->assertSame('low', $status['O+']['status']);
        $this->assertSame(now()->localDate()->addDays(3)->toDateString(), $status['O+']['runs_out']->toDateString());
        $this->assertSame(now()->localDate()->addDays(30)->toDateString(), $status['B+']['runs_out']->toDateString());
        $this->assertNull($status['A+']['runs_out']); // nothing dispatched, so no rate to project from

        $this->actingAs($org->user)->get(route('organization.stock.index'))->assertOk()
            ->assertSee('<strong>O+</strong> may run out around <strong>'.now()->localDate()->addDays(3)->format('M j').'</strong>', false)
            ->assertDontSee('<strong>B+</strong> may run out', false);
    }

    public function test_forecasts_outlooks_and_stock_alerts_never_change_the_order_of_requests(): void
    {
        $org = $this->organization();
        $donor = $this->donor('O+', 'approved');
        $this->stock($org, 'O+', 6);

        $make = fn (string $name, ?string $urgency, int $daysLeft, int $hoursAgo) => tap($this->bloodRequest($org, [
            'hospital_location' => $name,
            'priority_confirmed' => $urgency !== null,
            'confirmed_urgency' => $urgency,
            'expires_at' => now()->addDays($daysLeft),
        ]))->forceFill(['created_at' => now()->subHours($hoursAgo)])->save();

        $make('Low soon', 'low', 1, 5);
        $make('Critical later', 'critical', 9, 1);
        $make('Unreviewed', null, 2, 3);
        $make('Critical sooner', 'critical', 3, 2);

        $memberOrder = fn () => $this->actingAs($donor)->get(route('requests.index'))->viewData('requests')->pluck('hospital_location')->all();
        $orgOrder = fn () => collect($this->actingAs($org->user)->get(route('organization.requests.index'))->viewData('requests')->items())->pluck('hospital_location')->all();

        // The blood bank's priority first, then the soonest needed-by date; the org list is newest first.
        $this->assertSame(['Critical sooner', 'Critical later', 'Low soon', 'Unreviewed'], $memberOrder());
        $before = $orgOrder();
        $this->assertSame(['Critical later', 'Critical sooner', 'Unreviewed', 'Low soon'], $before);

        // Stock falls to critical (an alert opens) and the forecast, outlook and stockout date are worked out.
        BloodStock::where('organization_id', $org->id)->where('blood_type', 'O+')->first()->decrement('units_available', 5);
        $this->assertSame(1, StockAlert::open()->count());
        DemandForecast::all($org);
        DemandForecast::outlook($org, collect(['O+' => 1]));
        StockStatus::forUnits(collect(['O+' => 1]), $org);
        $this->artisan('bloodlink:check-stock')->assertSuccessful();

        $this->assertSame(['Critical sooner', 'Critical later', 'Low soon', 'Unreviewed'], $memberOrder());
        $this->assertSame($before, $orgOrder());
    }

    // ---- Donor contact details stay hidden from organizations ----

    public function test_organizations_find_donors_without_seeing_their_email_or_phone(): void
    {
        $org = $this->organization();
        $donor = User::factory()->create(['name' => 'Maria Santos', 'email' => 'maria.santos@example.test', 'phone' => '09171234567', 'city' => 'Panabo City']);

        $byName = $this->actingAs($org->user)->getJson('/organization/donors/search?q=Maria')->assertOk()->json();
        $this->assertSame([$donor->id], array_column($byName, 'id'));
        $this->assertArrayNotHasKey('email', $byName[0]);
        $this->assertSame('Panabo City', $byName[0]['city']);
        $this->assertStringNotContainsString('maria.santos@', json_encode($byName));

        // Only the exact email finds someone, so typing part of an address reveals nothing.
        $this->assertSame([], $this->actingAs($org->user)->getJson('/organization/donors/search?q=example.test')->json());
        $this->assertSame([$donor->id], array_column($this->actingAs($org->user)->getJson('/organization/donors/search?q=maria.santos@example.test')->json(), 'id'));

        $this->actingAs($org->user)->get(route('organization.checkin', $donor->checkinCode()))->assertOk()
            ->assertSee('Maria Santos')
            ->assertDontSee('09171234567')
            ->assertDontSee('maria.santos@example.test');
    }

    // ---- Dispatch and the unit ledger ----

    public function test_dispatch_needs_confirmed_priority_then_consumes_units(): void
    {
        $org = $this->organization();
        $request = $this->bloodRequest($org);
        $this->stock($org, 'O+', 3);

        $this->actingAs($org->user)->post("/organization/requests/{$request->id}/dispatch");
        $this->assertSame('open', $request->fresh()->status);

        $this->actingAs($org->user)->post("/organization/requests/{$request->id}/priority", ['confirmed_urgency' => 'critical']);
        $this->actingAs($org->user)->post("/organization/requests/{$request->id}/dispatch");

        $this->assertSame('fulfilled', $request->fresh()->status);
        $this->assertSame(1, $this->unitsAvailable($org, 'O+'));
        $this->assertSame(1, $this->counter($org, 'O+'));
        $this->assertDatabaseHas('stock_movements', ['organization_id' => $org->id, 'type' => 'DISPATCH', 'change' => -2, 'blood_request_id' => $request->id]);
        $this->assertSame(2, BloodUnit::where('dispatched_request_id', $request->id)->where('status', 'used')->count());
        $this->assertNotNull($request->fresh()->dispatched_at);
        $this->assertSame($org->user_id, $request->fresh()->dispatched_by);
        $this->assertSame(1, $request->requester->notifications()->where('data->title', 'like', '%priority%')->count());
    }

    public function test_dispatch_without_enough_stock_puts_the_request_on_hold(): void
    {
        $org = $this->organization();
        $request = $this->bloodRequest($org, ['priority_confirmed' => true, 'confirmed_urgency' => 'medium']);
        $this->stock($org, 'O+', 1);

        $this->actingAs($org->user)->post("/organization/requests/{$request->id}/dispatch");

        $this->assertSame('awaiting_stock', $request->fresh()->status);
        $this->assertSame(1, $this->unitsAvailable($org, 'O+'));
    }

    public function test_the_dispatch_class_works_without_a_web_request_and_reports_each_outcome(): void
    {
        // The simulation calls it like this: nobody signed in, the acting staff member passed in.
        $dispatch = app(DispatchBloodRequest::class);
        $org = $this->organization();
        $this->stock($org, 'O+', 3);
        $this->assertGuest();

        $unconfirmed = $this->bloodRequest($org);
        $result = $dispatch->handle($org, $unconfirmed, $org->user);
        $this->assertSame(DispatchResult::PRIORITY_NOT_CONFIRMED, $result->outcome);
        $this->assertSame('open', $unconfirmed->fresh()->status);

        $request = $this->bloodRequest($org, ['priority_confirmed' => true, 'confirmed_urgency' => 'medium']);
        $result = $dispatch->handle($org, $request, $org->user);
        $this->assertTrue($result->fulfilled());
        $this->assertSame('fulfilled', $request->fresh()->status);
        $this->assertSame($org->user_id, $request->fresh()->dispatched_by);
        $this->assertSame(1, $this->unitsAvailable($org, 'O+'));
        $this->assertSame(1, $this->counter($org, 'O+'));
        $this->assertDatabaseHas('stock_movements', ['organization_id' => $org->id, 'type' => 'DISPATCH', 'change' => -2, 'blood_request_id' => $request->id, 'user_id' => $org->user_id]);

        $this->assertSame(DispatchResult::ALREADY_FULFILLED, $dispatch->handle($org, $request, $org->user)->outcome);
        $this->assertSame(1, $this->counter($org, 'O+'));

        $held = $this->bloodRequest($org, ['priority_confirmed' => true, 'confirmed_urgency' => 'medium']);
        $result = $dispatch->handle($org, $held, $org->user);
        $this->assertSame(DispatchResult::AWAITING_STOCK, $result->outcome);
        $this->assertSame(1, $result->available);
        $this->assertSame('awaiting_stock', $held->fresh()->status);
        $this->assertSame(1, $this->counter($org, 'O+'));

        $expired = $this->bloodRequest($org, ['priority_confirmed' => true, 'status' => 'expired']);
        $this->assertSame(DispatchResult::EXPIRED, $dispatch->handle($org, $expired, $org->user)->outcome);
    }

    public function test_the_intake_class_works_without_a_web_request_for_each_source_and_refusal(): void
    {
        $intake = app(RecordIntake::class);
        $org = $this->organization();
        $staff = $org->user;
        $this->assertGuest();

        // A walk-in: bags, counter and movement together, no donation row.
        $result = $intake->handle($org, ['blood_type' => 'O+', 'units' => 2, 'walk_in_name' => ' Ana Cruz '], $staff);
        $this->assertTrue($result->recorded());
        $this->assertCount(2, $result->numbers);
        $this->assertNull($result->donation);
        $this->assertSame(2, $this->unitsAvailable($org, 'O+'));
        $this->assertSame(2, $this->counter($org, 'O+'));
        $this->assertDatabaseHas('stock_movements', ['organization_id' => $org->id, 'type' => 'INTAKE', 'change' => 2, 'reference' => 'walk-in: Ana Cruz', 'user_id' => $staff->id]);

        // A transfer names the facility.
        $intake->handle($org, ['blood_type' => 'A+', 'units' => 3, 'source' => 'transfer', 'transfer_from' => '  Davao   Regional  Hospital '], $staff);
        $this->assertSame(3, $this->counter($org, 'A+'));
        $this->assertDatabaseHas('stock_movements', ['organization_id' => $org->id, 'blood_type' => 'A+', 'reference' => 'Transfer from Davao Regional Hospital']);

        // A registered member: one bag, a donation in their history, verified card and waiting period started.
        $member = User::factory()->create();
        $result = $intake->handle($org, ['blood_type' => 'B+', 'units' => 1, 'source' => 'drive', 'reference_id' => $member->id, 'collected_on' => now()->localDate()->subDays(2)->toDateString()], $staff);
        $this->assertTrue($result->recorded());
        $this->assertSame($member->id, $result->donation->donor_id);
        $this->assertSame($result->donation->id, BloodUnit::where('organization_id', $org->id)->where('blood_type', 'B+')->value('donation_id'));
        $profile = DonorProfile::where('user_id', $member->id)->first();
        $this->assertSame('approved', $profile->verification_status);
        $this->assertSame($staff->id, $profile->verified_by);
        $this->assertSame(now()->localDate()->subDays(2)->toDateString(), $profile->last_donation_date->toDateString());
        $this->assertDatabaseHas('stock_movements', ['organization_id' => $org->id, 'blood_type' => 'B+', 'reference' => 'registered donor']);

        // Refusals write nothing.
        $before = [StockMovement::count(), BloodUnit::count()];
        $this->assertSame(IntakeResult::ONE_BAG_ONLY, $intake->handle($org, ['blood_type' => 'B+', 'units' => 2, 'source' => 'drive', 'reference_id' => $member->id], $staff)->outcome);
        $this->assertSame(IntakeResult::NOT_A_MEMBER, $intake->handle($org, ['blood_type' => 'B+', 'units' => 1, 'source' => 'drive', 'reference_id' => User::factory()->create(['role' => 'admin'])->id], $staff)->outcome);
        $this->assertSame(IntakeResult::ALREADY_EXPIRED, $intake->handle($org, ['blood_type' => 'B+', 'units' => 1, 'expires_at' => now()->localDate()->toDateString()], $staff)->outcome);
        $this->assertSame($before, [StockMovement::count(), BloodUnit::count()]);
        $this->assertSame(1, $this->counter($org, 'B+'));
    }

    public function test_the_drive_donation_class_works_without_a_web_request_for_each_outcome(): void
    {
        $log = app(LogDriveDonation::class);
        $org = $this->organization();
        $drive = $this->drive($org);
        $staff = $org->user;
        $member = User::factory()->create();
        $this->assertGuest();

        // Attended: the row, a bag expiring the shelf life after the drive, the counter, a movement linked to the drive, a verified donor.
        $result = $log->handle($org, $drive, ['blood_type' => 'AB+', 'donor_id' => $member->id, 'attended' => true], $staff);
        $this->assertTrue($result->logged());
        $this->assertSame(1, $this->counter($org, 'AB+'));
        $bag = BloodUnit::where('drive_donation_id', $result->donation->id)->first();
        $this->assertSame($member->id, $bag->donor_id);
        $this->assertSame($drive->date->copy()->addDays(config('blood.shelf_life_days'))->toDateString(), $bag->expires_at->toDateString());
        $this->assertDatabaseHas('stock_movements', ['organization_id' => $org->id, 'type' => 'INTAKE', 'drive_id' => $drive->id, 'user_id' => $staff->id]);
        $profile = DonorProfile::where('user_id', $member->id)->first();
        $this->assertSame('approved', $profile->verification_status);
        $this->assertSame($drive->date->toDateString(), $profile->last_donation_date->toDateString());

        // A no-show is a row and nothing else.
        $result = $log->handle($org, $drive, ['blood_type' => 'AB+', 'donor_id' => User::factory()->create()->id, 'attended' => false], $staff);
        $this->assertTrue($result->logged());
        $this->assertSame(1, $this->counter($org, 'AB+'));
        $this->assertSame(0, BloodUnit::where('drive_donation_id', $result->donation->id)->count());

        // A walk-in has no donor and no card.
        $this->assertTrue($log->handle($org, $drive, ['blood_type' => 'O-', 'attended' => true, 'walk_in_name' => 'Walk-in'], $staff)->logged());
        $this->assertSame(1, $this->counter($org, 'O-'));

        // Refusals write nothing.
        $before = [DriveDonation::count(), BloodUnit::count(), StockMovement::count()];
        $this->assertSame(DriveDonationResult::NOT_A_MEMBER, $log->handle($org, $drive, ['blood_type' => 'O-', 'donor_id' => User::factory()->create(['role' => 'admin'])->id, 'attended' => true], $staff)->outcome);
        $cancelled = $this->drive($org, ['status' => 'cancelled']);
        $this->assertSame(DriveDonationResult::DRIVE_CANCELLED, $log->handle($org, $cancelled, ['blood_type' => 'O-', 'attended' => true], $staff)->outcome);
        $this->assertSame($before, [DriveDonation::count(), BloodUnit::count(), StockMovement::count()]);
    }

    public function test_an_organization_cannot_act_on_another_organizations_request(): void
    {
        $request = $this->bloodRequest($this->organization(), ['priority_confirmed' => true]);

        $this->actingAs($this->organization()->user)
            ->post("/organization/requests/{$request->id}/dispatch")
            ->assertForbidden();
    }

    // ---- Bags: one unit is one bag, numbered and traceable ----

    public function test_every_bag_gets_its_own_number_per_organization_and_year(): void
    {
        $org = $this->organization();
        $other = $this->organization();
        $year = now()->toDisplay()->format('Y');

        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'O+', 'units' => 3, 'volume_ml' => 500])
            ->assertSessionHas('success', "Added 3 bags of O+ to stock: BL-{$org->id}-{$year}-000001 to BL-{$org->id}-{$year}-000003.");
        $this->stock($org, 'A+', 1);
        $this->stock($other, 'A+', 1);

        $this->assertSame(
            ["BL-{$org->id}-{$year}-000001", "BL-{$org->id}-{$year}-000002", "BL-{$org->id}-{$year}-000003", "BL-{$org->id}-{$year}-000004"],
            BloodUnit::where('organization_id', $org->id)->orderBy('id')->pluck('unit_number')->all()
        );
        $this->assertSame("BL-{$other->id}-{$year}-000001", BloodUnit::where('organization_id', $other->id)->value('unit_number'));

        // The volume typed in is kept; a bag recorded without one gets the standard 450 mL.
        $this->assertSame([500, 500, 500, 450], BloodUnit::where('organization_id', $org->id)->orderBy('id')->pluck('volume_ml')->all());
    }

    public function test_a_bag_volume_outside_the_accepted_range_is_refused(): void
    {
        $org = $this->organization();

        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'O+', 'units' => 1, 'volume_ml' => 50])
            ->assertSessionHasErrors('volume_ml');
        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'O+', 'units' => 1, 'volume_ml' => 900])
            ->assertSessionHasErrors('volume_ml');
        $this->assertSame(0, BloodUnit::count());
    }

    public function test_the_request_page_lists_the_bags_issued_to_it(): void
    {
        $org = $this->organization();
        $request = $this->bloodRequest($org, ['priority_confirmed' => true, 'confirmed_urgency' => 'medium']);
        $this->stock($org, 'O+', 3);

        $this->actingAs($org->user)->post("/organization/requests/{$request->id}/dispatch");

        $issued = BloodUnit::where('dispatched_request_id', $request->id)->orderBy('unit_number')->pluck('unit_number');
        $this->assertCount(2, $issued);
        $this->actingAs($org->user)->get("/organization/requests/{$request->id}")->assertOk()
            ->assertSee('Bags Issued (2)')
            ->assertSee($issued[0])
            ->assertSee($issued[1]);
    }

    // ---- Drive donations ----

    public function test_logging_and_removing_a_drive_donation_keeps_the_ledger_in_step(): void
    {
        $org = $this->organization();
        $donor = User::factory()->create();
        $drive = DonationDrive::create([
            'organization_id' => $org->id,
            'title' => 'Community Drive',
            'city' => 'Panabo City',
            'date' => now()->toDateString(),
            'status' => 'ongoing',
        ]);

        $this->actingAs($org->user)->post("/organization/drives/{$drive->id}/donations", [
            'blood_type' => 'B+',
            'units_donated' => 2,
            'attended' => 1,
            'donor_id' => $donor->id,
        ]);

        // One person's donation is one bag, whatever number is sent.
        $this->assertSame(1, $this->unitsAvailable($org, 'B+'));
        $this->assertSame(1, $this->counter($org, 'B+'));
        $this->assertSame('approved', $donor->donorProfile->verification_status);
        $this->assertSame('B+', $donor->donorProfile->blood_type);
        $this->assertSame(1, $donor->notifications()->where('type', DriveDonationRecorded::class)->count());

        $donation = DriveDonation::firstOrFail();
        $this->assertSame(1, $donation->units_donated);
        $this->assertSame(1, BloodUnit::where('drive_donation_id', $donation->id)->count());
        $this->assertDatabaseHas('stock_movements', ['type' => 'INTAKE', 'drive_id' => $drive->id]);
        $this->actingAs($org->user)->delete("/organization/drives/{$drive->id}/donations/{$donation->id}");

        $this->assertDatabaseCount('drive_donations', 0);
        $this->assertSame(0, $this->unitsAvailable($org, 'B+'));
        $this->assertSame(0, $this->counter($org, 'B+'));
        $this->assertSame(2, StockMovement::where('organization_id', $org->id)->count());
    }

    public function test_a_drive_donation_does_not_overwrite_a_recorded_blood_type(): void
    {
        $org = $this->organization();
        $donor = $this->donor('O+');
        $drive = DonationDrive::create([
            'organization_id' => $org->id,
            'title' => 'Community Drive',
            'city' => 'Panabo City',
            'date' => now()->toDateString(),
            'status' => 'ongoing',
        ]);

        $this->actingAs($org->user)->post("/organization/drives/{$drive->id}/donations", [
            'blood_type' => 'AB-',
            'units_donated' => 1,
            'attended' => 1,
            'donor_id' => $donor->id,
        ]);

        $this->assertSame('O+', $donor->donorProfile->fresh()->blood_type);
        $this->assertSame('approved', $donor->donorProfile->fresh()->verification_status);
    }

    // ---- Donors responding to requests ----

    public function test_the_open_requests_page_never_shows_the_requester(): void
    {
        $request = $this->bloodRequest($this->organization());

        $this->actingAs($this->donor())->get('/open-requests')
            ->assertOk()
            ->assertSee('Rivera Hospital')
            ->assertDontSee($request->requester->name)
            ->assertDontSee($request->requester->email);
    }

    public function test_the_blood_bank_team_is_told_when_a_request_arrives_without_the_requester_named(): void
    {
        Notification::fake();
        $org = $this->organization();
        $requester = User::factory()->create(['name' => 'Rosa Requester']);
        $outsider = User::factory()->create();

        $request = $this->postRequest($org, $requester, 'A+', 2);

        Notification::assertSentTo($org->user, NewBloodRequest::class, function (NewBloodRequest $n) use ($org, $request) {
            $data = $n->toArray($org->user);

            return $data['request_id'] === $request->id && $data['link'] === 'request'
                && str_contains($data['title'], '2 bags of A+')
                && ! str_contains($data['title'].$data['subtitle'], 'Rosa Requester');
        });
        Notification::assertNotSentTo([$requester, $outsider], NewBloodRequest::class);
    }

    public function test_the_blood_bank_team_is_told_when_a_donor_offers_to_help(): void
    {
        Notification::fake();
        $org = $this->organization();
        $request = $this->bloodRequest($org);
        $donor = $this->donor('O+');

        $this->actingAs($donor)->post("/open-requests/{$request->id}/respond");

        Notification::assertSentTo($org->user, DonorOfferedHelp::class, function (DonorOfferedHelp $n) use ($org, $request, $donor) {
            $data = $n->toArray($org->user);

            return $data['request_id'] === $request->id && str_contains($data['title'], $donor->name)
                && ! str_contains($data['title'].$data['subtitle'], $donor->email);
        });

        // A repeated offer is refused and does not notify again.
        $this->actingAs($donor)->post("/open-requests/{$request->id}/respond");
        Notification::assertSentToTimes($org->user, DonorOfferedHelp::class, 1);
    }

    public function test_a_donor_card_sent_with_the_sign_up_form_waits_for_review_like_any_other(): void
    {
        Notification::fake();
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post('/register', $this->registration([
            'blood_type' => 'B-',
            'id_document' => UploadedFile::fake()->create('card.pdf', 20, 'application/pdf'),
        ]))->assertRedirect(route('dashboard', absolute: false));

        Notification::assertSentTo($admin, ReviewWaiting::class, fn (ReviewWaiting $n) => $n->toArray($admin)['review'] === 'donors'
            && str_contains($n->toArray($admin)['title'], '(B-) when signing up'));

        // Signing up without a card sends nothing to administrators.
        auth()->logout();
        $this->post('/register', $this->registration(['email' => 'plain@example.test']));
        Notification::assertSentToTimes($admin, ReviewWaiting::class, 1);
    }

    public function test_only_users_with_a_donor_card_can_offer_to_help(): void
    {
        $request = $this->bloodRequest($this->organization());

        $this->actingAs(User::factory()->create())
            ->post("/open-requests/{$request->id}/respond")
            ->assertRedirect(route('donors.create'));
        $this->assertDatabaseCount('responses', 0);

        $donor = $this->donor();
        $this->actingAs($donor)->post("/open-requests/{$request->id}/respond");
        $this->actingAs($donor)->post("/open-requests/{$request->id}/respond");

        $this->assertSame(1, Response::where('donor_id', $donor->id)->count());
    }

    public function test_a_confirmed_donors_donation_goes_into_stock_and_verifies_them(): void
    {
        $org = $this->organization();
        $request = $this->bloodRequest($org);
        $donor = $this->donor('O+');

        $this->actingAs($donor)->post("/open-requests/{$request->id}/respond");
        $response = Response::firstOrFail();

        // Not confirmed yet: recording is refused.
        $this->actingAs($org->user)->post("/organization/requests/{$request->id}/responses/{$response->id}/donation", ['blood_type' => 'O+', 'units' => 1]);
        $this->assertDatabaseCount('donations', 0);

        $this->actingAs($org->user)->post("/organization/requests/{$request->id}/responses/{$response->id}", ['status' => 'confirmed']);
        $this->actingAs($org->user)->post("/organization/requests/{$request->id}/responses/{$response->id}/donation", ['blood_type' => 'O+', 'units' => 2]);

        // One bag per donation, even if a larger number is sent.
        $this->assertDatabaseHas('donations', ['donor_id' => $donor->id, 'blood_request_id' => $request->id, 'blood_type' => 'O+', 'units' => 1]);
        $this->assertSame(1, $this->unitsAvailable($org, 'O+'));
        $this->assertSame(1, $this->counter($org, 'O+'));
        $this->assertSame(1, BloodUnit::where('donation_id', Donation::firstOrFail()->id)->count());
        $this->assertDatabaseHas('stock_movements', ['type' => 'INTAKE', 'blood_request_id' => $request->id]);
        $this->assertSame('approved', $donor->donorProfile->fresh()->verification_status);
        $this->assertSame('open', $request->fresh()->status);

        // A second recording for the same donor is refused.
        $this->actingAs($org->user)->post("/organization/requests/{$request->id}/responses/{$response->id}/donation", ['blood_type' => 'O+', 'units' => 1]);
        $this->assertSame(1, Donation::count());
    }

    // ---- Donor cards ----

    public function test_a_rejected_donor_can_submit_a_new_card_but_a_pending_one_cannot_duplicate(): void
    {
        Storage::fake('local');
        $card = fn () => [
            'blood_type' => 'A-',
            'id_document' => UploadedFile::fake()->create('card.pdf', 20, 'application/pdf'),
        ];

        $rejected = $this->donor('O+', 'rejected');
        $rejected->donorProfile->update(['rejection_note' => 'Unreadable photo']);

        $this->actingAs($rejected)->post('/become-donor', $card());

        $profile = $rejected->donorProfile->fresh();
        $this->assertSame(1, DonorProfile::where('user_id', $rejected->id)->count());
        $this->assertSame('pending', $profile->verification_status);
        $this->assertSame('A-', $profile->blood_type);
        $this->assertNull($profile->rejection_note);

        $pending = $this->donor('B+', 'pending');
        $this->actingAs($pending)->post('/become-donor', $card());

        $this->assertSame('B+', $pending->donorProfile->fresh()->blood_type);
        $this->assertSame(1, DonorProfile::where('user_id', $pending->id)->count());
    }

    public function test_the_admin_organizations_page_counts_only_open_requests_as_awaiting_priority(): void
    {
        $org = $this->organization();
        $this->bloodRequest($org);
        $this->bloodRequest($org, ['status' => 'expired']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/admin/organizations')
            ->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['awaiting_priority'] === 1);
    }

    // ---- Stock upkeep, public finder, demo data ----

    public function test_expired_units_are_taken_out_of_stock_by_the_expiry_command(): void
    {
        $org = $this->organization();
        $this->stock($org, 'A+', 3);
        BloodUnit::where('organization_id', $org->id)->limit(2)->update(['expires_at' => now()->localDate()->subDays(1)->toDateString()]);

        $this->artisan('bloodlink:expire-units')->assertSuccessful();

        $this->assertSame(1, $this->unitsAvailable($org, 'A+'));
        $this->assertSame(1, $this->counter($org, 'A+'));
        $this->assertSame(2, BloodUnit::where('status', 'expired')->count());
        $this->assertDatabaseHas('stock_movements', ['organization_id' => $org->id, 'type' => 'DISCARD', 'change' => -2]);

        // Running it again changes nothing.
        $this->artisan('bloodlink:expire-units')->assertSuccessful();
        $this->assertSame(1, $this->counter($org, 'A+'));
        $this->assertSame(1, StockMovement::count());
        $this->assertSame(1, AuditLog::where('action', 'Units Expired')->whereNull('admin_id')->count());
    }

    public function test_requests_past_their_need_by_date_are_closed_by_the_expiry_command(): void
    {
        Notification::fake();
        $org = $this->organization();
        $today = now()->localDate();

        $overdue = $this->bloodRequest($org, ['expires_at' => $today->copy()->subDay()->toDateString()]);
        $overdueWaiting = $this->bloodRequest($org, ['status' => 'awaiting_stock', 'expires_at' => $today->copy()->subDays(3)->toDateString()]);
        $dueToday = $this->bloodRequest($org, ['expires_at' => $today->toDateString()]);
        $noDate = $this->bloodRequest($org);
        $fulfilled = $this->bloodRequest($org, ['status' => 'fulfilled', 'expires_at' => $today->copy()->subDay()->toDateString()]);

        $this->artisan('bloodlink:expire-requests')->assertSuccessful();

        $this->assertSame('expired', $overdue->fresh()->status);
        $this->assertSame('expired', $overdueWaiting->fresh()->status);
        $this->assertSame('open', $dueToday->fresh()->status);
        $this->assertSame('open', $noDate->fresh()->status);
        $this->assertSame('fulfilled', $fulfilled->fresh()->status);
        Notification::assertSentTo($overdue->requester, BloodRequestStatusUpdated::class);
        Notification::assertNotSentTo($dueToday->requester, BloodRequestStatusUpdated::class);

        // Running it again changes nothing.
        $this->artisan('bloodlink:expire-requests')->assertSuccessful();
        $this->assertSame(2, AuditLog::where('action', 'Request Expired')->whereNull('admin_id')->count());
    }

    public function test_stock_status_bands_follow_days_of_supply_and_the_small_number_rules(): void
    {
        // No units at all.
        $this->assertSame(['out_of_stock', null], StockStatus::status(0, 1.0));

        // No dispatch history: fixed floors (under 2 critical, under 5 low).
        $this->assertSame(['critical', null], StockStatus::status(1, 0));
        $this->assertSame(['low', null], StockStatus::status(4, 0));
        $this->assertSame(['normal', null], StockStatus::status(5, 0));

        // With history, by days of supply at 2 units a day (Canadian Blood Services: RED under 2 days,
        // AMBER 2-3 days; Ontario: 6-9 days is the optimum, so above 9 is oversupply).
        $this->assertSame(['critical', 1.5], StockStatus::status(3, 2.0));
        $this->assertSame(['low', 2.0], StockStatus::status(4, 2.0));
        $this->assertSame(['low', 3.0], StockStatus::status(6, 2.0));
        $this->assertSame(['normal', 3.5], StockStatus::status(7, 2.0));
        $this->assertSame(['normal', 4.0], StockStatus::status(8, 2.0));
        $this->assertSame(['normal', 7.0], StockStatus::status(14, 2.0));
        $this->assertSame(['normal', 9.0], StockStatus::status(18, 2.0));
        $this->assertSame(['oversupply', 10.0], StockStatus::status(20, 2.0));

        // Fewer than 2 units is critical however slow the use; a small pile is never oversupply.
        $this->assertSame('critical', StockStatus::status(1, 0.01)[0]);
        $this->assertSame('normal', StockStatus::status(9, 0.1)[0]);
    }

    public function test_the_stock_page_shows_the_days_behind_each_status_and_warns_when_bags_would_outlast_their_shelf_life(): void
    {
        // 20 A+ bags, 10 issued in the last 30 days: about 60 days of supply, longer than a bag keeps (35).
        $org = $this->organization();
        $org->forceFill(['created_at' => now()->subDays(60)])->save();
        $this->stock($org, 'A+', 20);
        $this->stock($org, 'B+', 2);
        StockMovement::create(['organization_id' => $org->id, 'blood_type' => 'A+', 'type' => 'DISPATCH', 'change' => -10]);

        $this->actingAs($org->user)->get(route('organization.stock.index'))->assertOk()
            ->assertSee('60 d')
            ->assertSee('id="outlastWarning"', false)
            ->assertSee('would last about 60 days at the recent rate')
            ->assertSee('How the status is worked out')
            ->assertSee('Low up to 3 days');
    }

    public function test_stock_status_uses_the_organizations_recent_dispatches(): void
    {
        $org = $this->organization();
        $org->forceFill(['created_at' => now()->subDays(60)])->save();
        $this->stock($org, 'O+', 6);

        // 30 units dispatched in the last 30 days is 1 a day, so 6 on hand is 6 days: normal.
        StockMovement::create(['organization_id' => $org->id, 'blood_type' => 'O+', 'type' => 'DISPATCH', 'change' => -30]);
        // Older dispatches fall outside the window.
        StockMovement::create(['organization_id' => $org->id, 'blood_type' => 'O+', 'type' => 'DISPATCH', 'change' => -90])
            ->forceFill(['created_at' => now()->subDays(45)])->save();

        $status = StockStatus::forUnits(collect(['O+' => 6, 'A-' => 0]), $org);
        $this->assertSame('normal', $status['O+']['status']);
        $this->assertSame(6.0, $status['O+']['days']);
        $this->assertSame('out_of_stock', $status['A-']['status']);

        $this->actingAs($org->user)->get('/organization/stock')->assertOk()
            ->assertSee('Out of stock')
            ->assertSee('Wastage');
    }

    public function test_the_public_finder_lists_upcoming_drives_with_or_without_coordinates(): void
    {
        $org = $this->organization();
        $drive = fn (array $attributes) => DonationDrive::create($attributes + [
            'organization_id' => $org->id,
            'city' => 'Panabo City',
            'date' => now()->localDate()->addDays(2)->toDateString(),
            'status' => 'upcoming',
        ]);

        $drive(['title' => 'Mapped Drive', 'latitude' => 7.3, 'longitude' => 125.6]);
        $drive(['title' => 'Unmapped Drive']);
        $drive(['title' => 'Cancelled Drive', 'status' => 'cancelled']);
        $drive(['title' => 'Past Drive', 'date' => now()->localDate()->subDays(3)->toDateString()]);

        $this->get('/find-drive')
            ->assertOk()
            ->assertSee('Mapped Drive')
            ->assertSee('Unmapped Drive')
            ->assertDontSee('Cancelled Drive')
            ->assertDontSee('Past Drive');
    }

    public function test_the_demo_seeder_builds_consistent_data_and_runs_only_once(): void
    {
        $this->seed(DemoSeeder::class);

        $org = Organization::where('org_name', 'Demo City Blood Bank')->firstOrFail();
        foreach (BloodStock::where('organization_id', $org->id)->get() as $stock) {
            $this->assertSame((int) $stock->units_available, $this->unitsAvailable($org, $stock->blood_type), "Counter and units differ for {$stock->blood_type}");
        }
        $this->assertSame(3, DonationDrive::count());
        $this->assertSame(3, BloodRequest::count());

        $users = User::count();
        $this->seed(DemoSeeder::class);
        $this->assertSame($users, User::count());

        // The demo organization can sign in to its portal and see its pages.
        $this->actingAs($org->user)->get('/organization/dashboard')->assertOk();
        $this->actingAs($org->user)->get('/organization/stock')->assertOk();
        $this->actingAs(User::where('email', 'donor1@bloodlink.demo')->first())->get('/donation-history')->assertOk()->assertSee('Demo Barangay Blood Drive');
    }

    public function test_the_demand_history_demo_seeder_is_labelled_leaves_stock_alone_and_runs_once(): void
    {
        $this->seed(DemandHistoryDemoSeeder::class); // without DemoSeeder it adds nothing
        $this->assertSame(0, BloodRequest::count());

        $this->seed(DemoSeeder::class);
        $movements = StockMovement::count();
        $this->seed(DemandHistoryDemoSeeder::class);
        $added = BloodRequest::where('notes', DemandHistoryDemoSeeder::NOTE)->count();
        $this->assertGreaterThan(50, $added);
        $this->assertSame($movements, StockMovement::count());

        $org = Organization::where('org_name', 'Demo City Blood Bank')->first();
        $this->assertNotNull(DemandForecast::all($org)['month']['forecast']);

        $this->seed(DemandHistoryDemoSeeder::class);
        $this->assertSame($added, BloodRequest::where('notes', DemandHistoryDemoSeeder::NOTE)->count());
    }

    // ---- Keeping history ----

    public function test_deleting_a_donor_keeps_their_response_to_a_request(): void
    {
        $request = $this->bloodRequest($this->organization());
        $donor = $this->donor();
        $this->actingAs($donor)->post("/open-requests/{$request->id}/respond");

        $this->actingAs(User::factory()->create(['role' => 'admin']))->delete("/admin/users/{$donor->id}");

        $this->assertDatabaseCount('responses', 1);
        $this->assertNull(Response::firstOrFail()->donor_id);
        $this->actingAs($request->organization->user)->get("/organization/requests/{$request->id}")->assertOk()->assertSee('Account deleted');
    }

    public function test_new_accounts_default_to_the_requester_role(): void
    {
        $id = DB::table('users')->insertGetId(['name' => 'Raw Insert', 'email' => 'raw@example.test', 'password' => 'x']);

        $this->assertSame('requester', User::findOrFail($id)->role);
    }

    public function test_deleting_a_user_keeps_their_blood_requests(): void
    {
        $request = $this->bloodRequest($this->organization());
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->delete("/admin/users/{$request->requester_id}");

        $this->assertNotNull($request->fresh());
        $this->assertNull($request->fresh()->requester_id);
    }

    // ---- Drive sign-ups and automatic drive status ----

    private function drive(Organization $org, array $attributes = []): DonationDrive
    {
        return DonationDrive::create($attributes + [
            'organization_id' => $org->id,
            'title' => 'Barangay Drive',
            'city' => 'Panabo City',
            'date' => now()->localDate()->addDays(3)->toDateString(),
            'start_time' => '08:00:00',
            'status' => 'upcoming',
        ]);
    }

    public function test_the_organization_dashboard_does_not_count_cancelled_drives_as_upcoming(): void
    {
        $org = $this->organization();
        $this->drive($org);
        $this->drive($org, ['title' => 'Called-off Drive', 'status' => 'cancelled']);

        $this->actingAs($org->user)->get(route('organization.dashboard'))->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['upcomingDrives'] === 1)
            ->assertDontSee('Called-off Drive');
    }

    public function test_dashboard_shortcuts_lead_to_the_items_that_need_action(): void
    {
        // The panel lists the first three requests waiting for a priority; the rest are one link to the
        // filtered list (the summary tile that used to carry this link was removed as a repeat).
        $org = $this->organization();
        foreach (range(1, 4) as $i) {
            $this->bloodRequest($org);
        }
        $this->actingAs($org->user)->get(route('organization.dashboard'))->assertOk()
            ->assertSee('1 more waiting for a priority')
            ->assertSee(e(route('organization.requests.index', ['status' => 'open', 'urgency' => 'unset'])), false);

        $pendingOrg = $this->organization('pending');
        $card = $this->donor('A+')->donorProfile;
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('href="#reviewQueue"', false)
            ->assertSee(e(route('admin.organizations.index', ['status' => 'pending'])).'#org-'.$pendingOrg->id, false)
            ->assertSee(e(route('admin.donors.index', ['status' => 'pending'])).'#donor-'.$card->id, false);

        $this->actingAs($admin)->get(route('admin.organizations.index', ['status' => 'pending']))
            ->assertSee('id="org-'.$pendingOrg->id.'"', false);
        $this->actingAs($admin)->get(route('admin.donors.index', ['status' => 'pending']))
            ->assertSee('id="donor-'.$card->id.'"', false);
    }

    public function test_the_dashboard_feed_shows_one_entry_per_drive_and_the_activity_log_shows_all(): void
    {
        $org = $this->organization();
        $member = User::factory()->create();
        $drive = DonationDrive::create([
            'organization_id' => $org->id,
            'title' => 'Barangay Drive',
            'city' => 'Panabo City',
            'date' => now()->localDate()->addDay()->toDateString(),
            'status' => 'upcoming',
        ]);
        DriveSignup::create(['drive_id' => $drive->id, 'user_id' => $member->id, 'status' => 'signed_up']);
        foreach (['tomorrow', 'today'] as $when) {
            $member->notify(new DriveReminder($drive, $when));
        }

        $about = fn ($entries) => $entries->where('drive_id', $drive->id)->count();
        $this->assertSame(1, $about(UserActivityFeed::forUser($member, 4, onePerDrive: true)));
        $this->assertSame(3, $about(UserActivityFeed::forUser($member)));
    }

    public function test_every_portal_has_a_phone_menu_and_a_bell_with_the_unread_count(): void
    {
        $member = User::factory()->create();
        $member->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => BloodRequestStatusUpdated::class,
            'data' => ['title' => 'Your request was fulfilled.', 'request_id' => 1, 'event' => 'fulfilled'],
        ]);

        // Phone top bar opens the sidebar drawer; the bell carries the count; the dashboard bell item leads to My Requests.
        $this->actingAs($member)->get(route('dashboard'))->assertOk()
            ->assertSee('data-bs-target="#appSidebar"', false)
            ->assertSee('id="appSidebar"', false)
            ->assertSee('aria-label="Notifications, 1 unread"', false)
            ->assertDontSee('<span class="nav-badge" aria-label="1 unread">1</span>', false)   // the bell already says it
            ->assertSee('href="'.route('ui.my-requests').'" class="md-bell-item"', false);

        // Other pages have no bell on a computer, so the sidebar item carries the count there.
        $this->actingAs($member)->get(route('ui.my-requests'))->assertOk()
            ->assertSee('<span class="nav-badge" aria-label="1 unread">1</span>', false);

        // Opening the Activity Log marks it read, so the count goes away.
        $this->actingAs($member)->get(route('ui.activity-log'))->assertOk();
        $this->actingAs($member)->get(route('dashboard'))->assertDontSee('1 unread');

        $org = $this->organization();
        $this->actingAs($org->user)->get(route('organization.dashboard'))->assertOk()
            ->assertSee('id="appSidebar"', false)
            ->assertSee('href="'.route('organization.notifications.index').'" class="app-topbar-btn"', false);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('id="appSidebar"', false)
            ->assertSee('href="'.route('admin.notifications.index').'" class="app-topbar-btn"', false);
    }

    public function test_requests_by_status_reads_the_same_on_every_page_that_charts_it(): void
    {
        $org = $this->organization();
        $request = $this->bloodRequest($org);
        $this->bloodRequest($org, ['status' => 'fulfilled', 'requester_id' => $request->requester_id]);
        $admin = User::factory()->create(['role' => 'admin']);
        $label = 'aria-label="Requests by status: 1 pending, 0 awaiting stock, 1 fulfilled, 0 expired"';

        $this->actingAs($org->user)->get(route('organization.dashboard'))->assertOk()->assertSee($label, false);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee($label, false)->assertDontSee('statusChart');
        $this->actingAs($request->requester)->get(route('ui.my-requests'))->assertOk()->assertSee($label, false);
    }

    public function test_the_organization_dashboard_lists_what_needs_attention_and_counts_every_bag_received(): void
    {
        $org = $this->organization();

        // Nothing to act on: no panel.
        $this->actingAs($org->user)->get(route('organization.dashboard'))->assertOk()->assertDontSee('Needs your attention');

        $waiting = $this->bloodRequest($org, ['blood_type_needed' => 'A+']);
        $this->stock($org, 'O+', 3);
        $held = $this->bloodRequest($org, ['blood_type_needed' => 'O+', 'units_needed' => 1, 'status' => 'awaiting_stock', 'priority_confirmed' => true, 'confirmed_urgency' => 'medium']);
        StockAlert::create(['organization_id' => $org->id, 'blood_type' => 'B-', 'status' => 'out_of_stock', 'units_on_hand' => 0]);
        BloodUnit::create(['organization_id' => $org->id, 'blood_type' => 'O+', 'source' => 'walk_in', 'expires_at' => now()->localDate()->addDay()->toDateString(), 'status' => 'available']);
        // Two walk-in bags through Record intake, the way staff add them.
        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'AB+', 'units' => 2])->assertSessionHasNoErrors();

        $this->actingAs($org->user)->get(route('organization.dashboard'))->assertOk()
            ->assertSee('Needs your attention')
            ->assertSee('Set the priority')
            ->assertSee(route('organization.requests.show', $waiting), false)
            ->assertSee('to release 1 bag', false)
            ->assertSee(route('organization.requests.show', $held), false)
            ->assertSee('name="blood_type" value="B-"', false)
            ->assertSee(e(route('organization.stock.index', ['panel' => 'expiring'])), false)
            ->assertViewHas('stats', fn ($stats) => $stats['receivedThisWeek'] === 2);

        // The link opens the expiring-bags drawer on the stock page.
        $this->actingAs($org->user)->get(route('organization.stock.index', ['panel' => 'expiring']))->assertOk()->assertSee('openExpiringPanel();', false);
    }

    public function test_the_member_dashboard_shows_where_an_open_request_stands_and_only_relevant_tiles(): void
    {
        $org = $this->organization();
        $request = $this->bloodRequest($org, ['blood_type_needed' => 'B+', 'units_needed' => 2]);
        $requester = $request->requester;

        // No donor card: the request strip, Become a donor and open requests, but no donation tiles.
        $this->actingAs($requester)->get(route('dashboard'))->assertOk()
            ->assertSee('id="activeRequest"', false)
            ->assertSee('2 bags · Test Blood Bank')
            ->assertSee('Being reviewed')
            ->assertDontSee('Priority confirmed')   // not confirmed yet, so never claimed
            ->assertSee('Become a donor')
            ->assertDontSee('Donor level');

        // Once the priority is set, and then while waiting for stock, the strip says so.
        $request->update(['priority_confirmed' => true, 'confirmed_urgency' => 'critical']);
        $this->actingAs($requester)->get(route('dashboard'))->assertSee('Priority set')->assertSee('step 2 of 3');
        $request->update(['status' => 'awaiting_stock']);
        $this->actingAs($requester)->get(route('dashboard'))->assertSee('Waiting for stock');

        // Once it is fulfilled there is nothing in progress, so no strip.
        $request->update(['status' => 'fulfilled', 'priority_confirmed' => true, 'confirmed_urgency' => 'low']);
        $this->actingAs($requester)->get(route('dashboard'))->assertDontSee('id="activeRequest"', false);

        // A donor sees the donation tiles.
        $this->actingAs($this->donor())->get(route('dashboard'))->assertOk()
            ->assertSee('Donor level')
            ->assertSee('You can donate')
            ->assertDontSee('id="activeRequest"', false);
    }

    public function test_stock_movements_read_in_plain_words_and_an_empty_trend_shows_no_chart(): void
    {
        $org = $this->organization();
        StockMovement::create(['organization_id' => $org->id, 'blood_type' => 'O+', 'type' => 'INTAKE', 'change' => 2, 'reference' => 'Walk-in: Juan']);
        StockMovement::create(['organization_id' => $org->id, 'blood_type' => 'O+', 'type' => 'DISCARD', 'change' => -1, 'reference' => 'spoiled']);

        // The dashboard only counts the week's intake; the movements themselves are read on their own page.
        $this->actingAs($org->user)->get(route('organization.dashboard'))->assertOk()
            ->assertSee('received in the last 7 days')
            ->assertDontSee('Walk-in: Juan');
        $this->actingAs($org->user)->get(route('organization.stock.movements'))->assertOk()
            ->assertSee('Walk-in: Juan')
            ->assertSee('<td>Received</td>', false)
            ->assertSee('<option value="DISCARD" >Discarded</option>', false);

        // The bags received above count as collected (the trend used to leave out stock-page intake).
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('id="trendChart"', false);

        // No requests or bags in six months: an empty state instead of two flat lines.
        StockMovement::query()->delete();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Nothing in the last six months')
            ->assertDontSee('id="trendChart"', false);
    }

    public function test_any_member_can_sign_up_for_a_drive_and_cancel_without_a_donor_card(): void
    {
        $drive = $this->drive($this->organization());
        $member = User::factory()->create();

        $this->actingAs($member)->post("/drives/{$drive->id}/signup")->assertSessionHas('success');
        $this->actingAs($member)->post("/drives/{$drive->id}/signup");

        $this->assertDatabaseCount('drive_signups', 1);
        $this->assertDatabaseHas('drive_signups', ['drive_id' => $drive->id, 'user_id' => $member->id, 'status' => 'signed_up']);
        $this->actingAs($member)->get("/drives/{$drive->id}")->assertOk()->assertSee('Cancel sign-up');
        $this->actingAs($member)->get('/drives')->assertOk()->assertSee('signed up', false);

        $this->actingAs($member)->delete("/drives/{$drive->id}/signup")->assertSessionHas('success');
        $this->assertDatabaseHas('drive_signups', ['user_id' => $member->id, 'status' => 'cancelled']);

        // Signing up again reuses the same row.
        $this->actingAs($member)->post("/drives/{$drive->id}/signup");
        $this->assertDatabaseCount('drive_signups', 1);
        $this->assertDatabaseHas('drive_signups', ['user_id' => $member->id, 'status' => 'signed_up']);
    }

    public function test_sign_up_is_refused_when_the_drive_is_full_started_or_cancelled_and_to_non_members(): void
    {
        $org = $this->organization();
        $full = $this->drive($org, ['max_signups' => 1]);
        $started = $this->drive($org, ['date' => now()->localDate()->toDateString(), 'start_time' => '00:00:00', 'status' => 'ongoing']);
        $cancelled = $this->drive($org, ['status' => 'cancelled']);

        $this->actingAs(User::factory()->create())->post("/drives/{$full->id}/signup");
        $late = User::factory()->create();

        $this->actingAs($late)->post("/drives/{$full->id}/signup")->assertSessionHas('error');
        $this->actingAs($late)->post("/drives/{$started->id}/signup")->assertSessionHas('error');
        $this->actingAs($late)->post("/drives/{$cancelled->id}/signup")->assertSessionHas('error');
        $this->actingAs($org->user)->post("/drives/{$this->drive($org)->id}/signup");

        $this->assertDatabaseCount('drive_signups', 1);
    }

    public function test_the_organization_sees_sign_ups_and_cancelling_a_drive_notifies_them(): void
    {
        $org = $this->organization();
        $drive = $this->drive($org);
        $member = User::factory()->create(['name' => 'Signed Up Sam']);
        $this->actingAs($member)->post("/drives/{$drive->id}/signup");

        $this->actingAs($org->user)->get("/organization/drives/{$drive->id}")
            ->assertOk()
            ->assertSee('Signed Up Sam')
            ->assertSee('Expected');

        // A drive with sign-ups is cancelled, not deleted.
        $this->actingAs($org->user)->delete("/organization/drives/{$drive->id}")->assertSessionHas('error');
        $this->assertNotNull($drive->fresh());

        $this->actingAs($org->user)->post("/organization/drives/{$drive->id}/status", ['status' => 'cancelled']);
        $this->actingAs($org->user)->post("/organization/drives/{$drive->id}/status", ['status' => 'cancelled']);

        $this->assertSame(1, $member->notifications()->where('type', DriveCancelled::class)->count());
    }

    public function test_a_signed_up_member_is_attended_once_logged_and_a_no_show_once_the_drive_is_completed(): void
    {
        $org = $this->organization();
        $drive = $this->drive($org);
        $came = User::factory()->create(['name' => 'Came Along']);
        $missed = User::factory()->create(['name' => 'Missed It']);
        $this->actingAs($came)->post("/drives/{$drive->id}/signup");
        $this->actingAs($missed)->post("/drives/{$drive->id}/signup");

        $this->actingAs($org->user)->post("/organization/drives/{$drive->id}/donations", [
            'blood_type' => 'O+',
            'units_donated' => 1,
            'attended' => 1,
            'donor_id' => $came->id,
        ]);
        $drive->update(['status' => 'completed']);

        $signups = $this->actingAs($org->user)->get("/organization/drives/{$drive->id}")->assertOk()->viewData('signups');

        $this->assertSame('attended', $signups->firstWhere('user_id', $came->id)->outcome);
        $this->assertSame('no_show', $signups->firstWhere('user_id', $missed->id)->outcome);
        $this->assertSame(1, $this->actingAs($org->user)->get("/organization/drives/{$drive->id}")->viewData('stats')['noShows']);
    }

    public function test_the_daily_command_moves_drives_by_date_and_reminds_sign_ups_once(): void
    {
        $org = $this->organization();
        $today = now()->localDate();
        $past = $this->drive($org, ['date' => $today->copy()->subDays(2)->toDateString()]);
        $now = $this->drive($org, ['date' => $today->toDateString()]);
        $tomorrow = $this->drive($org, ['date' => $today->copy()->addDay()->toDateString()]);
        $cancelled = $this->drive($org, ['date' => $today->copy()->subDays(2)->toDateString(), 'status' => 'cancelled']);

        $member = User::factory()->create();
        $this->actingAs($member)->post("/drives/{$tomorrow->id}/signup");

        $this->artisan('bloodlink:update-drives')->assertSuccessful();
        $this->artisan('bloodlink:update-drives')->assertSuccessful();

        $this->assertSame('completed', $past->fresh()->status);
        $this->assertSame('ongoing', $now->fresh()->status);
        $this->assertSame('upcoming', $tomorrow->fresh()->status);
        $this->assertSame('cancelled', $cancelled->fresh()->status);
        $this->assertSame(1, $member->notifications()->where('type', DriveReminder::class)->count());
    }

    public function test_signed_up_members_are_reminded_on_the_morning_of_the_drive_once(): void
    {
        Notification::fake();
        $org = $this->organization();
        $at = fn (string $time) => $this->travelTo(CarbonImmutable::parse($time, 'Asia/Manila'));

        $at('2026-11-15 18:00');
        $drive = $this->drive($org, ['date' => '2026-11-16', 'start_time' => '08:00:00', 'end_time' => '12:00:00']);
        $early = $this->drive($org, ['title' => 'Dawn Drive', 'date' => '2026-11-16', 'start_time' => '05:00:00', 'end_time' => '06:30:00']);
        $member = User::factory()->create();
        $this->actingAs($member)->post("/drives/{$drive->id}/signup");
        $dawn = User::factory()->create();
        $this->actingAs($dawn)->post("/drives/{$early->id}/signup");

        // Signed up on the morning itself: no reminder needed.
        $at('2026-11-16 05:00');
        $lastMinute = User::factory()->create();
        $this->actingAs($lastMinute)->post("/drives/{$drive->id}/signup");
        $this->assertSame(2, $drive->activeSignups()->count());

        // Too early in the morning.
        $at('2026-11-16 05:30');
        $this->artisan('bloodlink:update-drives')->assertSuccessful();
        Notification::assertNothingSent();

        $at('2026-11-16 07:05');
        $this->artisan('bloodlink:update-drives')->assertSuccessful();
        $this->artisan('bloodlink:update-drives')->assertSuccessful();

        $today = fn ($n) => $n->toArray($member)['when'] === 'today';
        Notification::assertSentToTimes($member, DriveReminder::class, 1);
        Notification::assertSentTo($member, DriveReminder::class, $today);
        Notification::assertNotSentTo($lastMinute, DriveReminder::class);
        Notification::assertNotSentTo($dawn, DriveReminder::class);   // that drive was already over
        $this->assertNotNull(DriveSignup::where('user_id', $member->id)->value('day_of_reminded_at'));
    }

    public function test_a_new_drive_is_announced_once_to_donors_in_its_city_who_can_give_by_its_date(): void
    {
        Notification::fake();
        $this->travelTo(CarbonImmutable::parse('2026-11-16 09:00', 'Asia/Manila'));
        $org = $this->organization();

        $match = $this->cityDonor('O+');
        $readyByThen = $this->cityDonor('A+', profile: ['last_donation_date' => '2026-08-25']);   // waiting today, free by Nov 30
        $tooSoon = $this->cityDonor('B+', profile: ['last_donation_date' => '2026-10-01']);
        $elsewhere = $this->cityDonor('O+', 'Davao City');
        $unavailable = $this->cityDonor('O+', profile: ['is_available' => false]);
        $optedOut = $this->cityDonor('O+');
        $optedOut->update(['drive_announcements' => false]);
        $noCard = User::factory()->create(['city' => 'Panabo City']);

        $this->actingAs($org->user)->post(route('organization.drives.store'), [
            'title' => 'Panabo Drive', 'city' => 'Panabo City', 'date' => '2026-11-30',
        ])->assertSessionHasNoErrors()->assertSessionHas('success', 'Donation drive posted. 2 donors in Panabo City were told about it.');

        $drive = DonationDrive::where('title', 'Panabo Drive')->sole();
        Notification::assertSentTo([$match, $readyByThen], NewDriveNearby::class);
        foreach ([$tooSoon, $elsewhere, $unavailable, $optedOut, $noCard, $org->user] as $user) {
            Notification::assertNotSentTo($user, NewDriveNearby::class);
        }
        $this->assertNotNull($drive->donors_announced_at);
        $this->assertTrue(AuditLog::where('action', 'Drive Announced')->exists());

        // Once per drive.
        $this->assertSame(0, DonorAlerts::forDrive($drive->fresh()));

        // A drive asking for chosen types only reaches donors of those types.
        $bNeg = $this->cityDonor('B-');
        $this->actingAs($org->user)->post(route('organization.drives.store'), [
            'title' => 'B- Drive', 'city' => 'Panabo City', 'date' => '2026-11-30', 'blood_types' => ['B-'],
        ])->assertSessionHas('success', 'Donation drive posted. 1 donor in Panabo City was told about it.');
        Notification::assertSentToTimes($bNeg, NewDriveNearby::class, 1);
        Notification::assertSentToTimes($match, NewDriveNearby::class, 1);
    }

    public function test_members_can_turn_drive_announcements_off_in_account_settings(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member)->get(route('profile.edit'))->assertOk()->assertSee('Tell me about new drives in my city');

        $this->actingAs($member)->patch(route('profile.notifications.update'), ['email_notifications' => '1', 'drive_announcements' => '0']);
        $this->assertFalse($member->fresh()->drive_announcements);
        $this->assertTrue($member->fresh()->email_notifications);

        // An organization account has no such switch, and cannot set it.
        $org = $this->organization();
        $this->actingAs($org->user)->get(route('profile.edit'))->assertOk()->assertDontSee('Tell me about new drives in my city');
        $this->actingAs($org->user)->patch(route('profile.notifications.update'), ['email_notifications' => '1', 'drive_announcements' => '0']);
        $this->assertTrue($org->user->fresh()->drive_announcements);
    }

    public function test_requesters_are_warned_once_the_day_before_an_unfilled_request_closes(): void
    {
        Notification::fake();
        $org = $this->organization();

        $this->travelTo(CarbonImmutable::parse('2026-11-15 10:00', 'Asia/Manila'));
        $closing = $this->bloodRequest($org, ['status' => 'awaiting_stock', 'expires_at' => '2026-11-17']);
        $fulfilled = $this->bloodRequest($org, ['status' => 'fulfilled', 'expires_at' => '2026-11-17']);
        $later = $this->bloodRequest($org, ['expires_at' => '2026-11-18']);

        $this->travelTo(CarbonImmutable::parse('2026-11-16 09:00', 'Asia/Manila'));
        $justPosted = $this->bloodRequest($org, ['expires_at' => '2026-11-17']);

        $this->artisan('bloodlink:expire-requests')->assertSuccessful();
        $this->artisan('bloodlink:expire-requests')->assertSuccessful();

        Notification::assertSentToTimes($closing->requester, RequestClosingSoon::class, 1);
        Notification::assertSentTo($closing->requester, RequestClosingSoon::class,
            fn ($n) => str_contains($n->toArray($closing->requester)['subtitle'], 'other facilities'));
        foreach ([$fulfilled, $later, $justPosted] as $request) {
            Notification::assertNotSentTo($request->requester, RequestClosingSoon::class);
        }
        $this->assertNotNull($closing->fresh()->closing_warned_at);
        $this->assertSame('awaiting_stock', $closing->fresh()->status);
    }

    // ---- Organization portal pages ----

    public function test_the_organization_pages_render_and_lead_with_the_organization_name(): void
    {
        $org = $this->organization();
        $this->stock($org, 'A+', 3);
        $this->bloodRequest($org);
        $this->drive($org);

        foreach (['/organization/dashboard', '/organization/stock', '/organization/stock/movements?type=INTAKE',
            '/organization/drives', '/organization/drives/create', '/organization/requests', '/organization/reports', '/organization/activity?q=drive',
            '/organization/settings', '/profile'] as $page) {
            $this->actingAs($org->user)->get($page)->assertOk()->assertSee('Test Blood Bank');
        }

        // The drive form lives on its own page, not on the dashboard.
        $this->actingAs($org->user)->get('/organization/dashboard')->assertDontSee('driveLocationMap');
        $this->actingAs($org->user)->get('/organization/drives/create')->assertSee('driveLocationMap');
    }

    public function test_posting_a_drive_opens_its_page_and_keeps_the_pin_and_limit(): void
    {
        $org = $this->organization();

        $response = $this->actingAs($org->user)->post('/organization/drives', [
            'title' => 'Plaza Drive',
            'city' => 'Panabo City',
            'date' => now()->localDate()->addDays(5)->toDateString(),
            'start_time' => '09:00',
            'latitude' => 7.3081234,
            'longitude' => 125.6842345,
            'max_signups' => 30,
        ]);

        $drive = DonationDrive::firstOrFail();
        $response->assertRedirect("/organization/drives/{$drive->id}");
        $this->assertSame(30, $drive->max_signups);
        $this->assertEqualsWithDelta(7.3081234, (float) $drive->latitude, 0.0000001);
    }

    public function test_the_stock_page_shows_only_the_latest_movements_and_the_rest_on_their_own_page(): void
    {
        $org = $this->organization();
        foreach (range(1, 9) as $i) {
            // Alternating types, so no two neighbours fold into one row.
            StockMovement::create(['organization_id' => $org->id, 'blood_type' => $i % 2 ? 'O+' : 'A+', 'type' => 'INTAKE', 'change' => 1, 'reference' => "batch-{$i}"]);
        }
        StockMovement::create(['organization_id' => $org->id, 'blood_type' => 'B-', 'type' => 'DISCARD', 'change' => -1, 'reference' => 'spoiled']);

        $stock = $this->actingAs($org->user)->get('/organization/stock')->assertOk();
        $this->assertCount(6, $stock->viewData('movements'));
        $this->assertSame(10, $stock->viewData('movementTotal'));

        $this->actingAs($org->user)->get('/organization/stock/movements')->assertOk()->assertSee('batch-1')->assertSee('spoiled');
        $this->actingAs($org->user)->get('/organization/stock/movements?type=DISCARD')->assertOk()->assertSee('spoiled')->assertDontSee('batch-1');
    }

    public function test_a_run_of_the_same_movement_is_one_row_with_a_count_on_the_stock_page(): void
    {
        $org = $this->organization();
        StockMovement::create(['organization_id' => $org->id, 'blood_type' => 'B-', 'type' => 'INTAKE', 'change' => 1, 'reference' => 'walk-in']);
        foreach (range(1, 5) as $i) {
            StockMovement::create(['organization_id' => $org->id, 'blood_type' => 'O+', 'type' => 'DISCARD', 'change' => -1, 'reference' => "bag-{$i}"]);
        }

        $stock = $this->actingAs($org->user)->get('/organization/stock')->assertOk();
        $rows = $stock->viewData('movements');
        $this->assertCount(2, $rows);
        $this->assertSame(5, $rows->first()->run_count);
        $this->assertSame(-5, $rows->first()->change);
        $stock->assertSee('&times; 5', false);

        // The full history still lists every movement on its own.
        $this->actingAs($org->user)->get('/organization/stock/movements')->assertOk()->assertSee('bag-1')->assertSee('bag-5');
        $this->assertSame(6, $stock->viewData('movementTotal'));
    }

    // ---- Admin pages ----

    public function test_the_admin_pages_render_with_their_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Root Admin']);
        $org = $this->organization('pending');
        $donor = $this->donor('AB-');
        $this->bloodRequest($this->organization());
        AuditLog::create(['admin_id' => $admin->id, 'action' => 'Organization Approved', 'description' => 'Sample entry.']);

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Platform overview')->assertSee('trendChart')
            ->assertSee('id="typeTable"', false)->assertDontSee('Donor cards by blood type');
        $this->actingAs($admin)->get('/admin/organizations?status=pending')->assertOk()->assertSee('Test Blood Bank')->assertSee('Approve');
        $this->actingAs($admin)->get('/admin/donors?status=pending')->assertOk()->assertSee($donor->name)->assertSee('AB-');
        $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee('Root Admin')->assertSee('Organization');
        $this->actingAs($admin)->get("/admin/users/{$donor->id}")->assertOk()->assertSee('Donor card')->assertSee('Delete this account');
        $this->actingAs($admin)->get("/admin/users/{$org->user_id}")->assertOk()->assertSee('Organization account');
        $this->actingAs($admin)->get("/admin/users/{$admin->id}")->assertOk()->assertSee('This is you')->assertDontSee('Delete this account');
        $this->actingAs($admin)->get('/admin/audit-log?q=Sample')->assertOk()->assertSee('Sample entry.');
    }

    public function test_pagination_uses_bootstrap_markup(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->count(25)->create();

        $this->actingAs($admin)->get('/admin/users')
            ->assertOk()
            ->assertSee('page-item', false)
            ->assertDontSee('rounded-l-md', false); // a class only the Tailwind pager uses
    }

    // ---- Member pages ----

    public function test_the_member_pages_render_for_a_donor_and_for_a_member_without_a_card(): void
    {
        $org = $this->organization();
        $org->update(['latitude' => 7.3, 'longitude' => 125.68]);
        $donor = $this->donor('O-', 'approved');
        $plain = User::factory()->create();
        $this->bloodRequest($org, ['requester_id' => $donor->id]);
        $this->drive($org, ['latitude' => 7.3, 'longitude' => 125.68]);

        $pages = ['/dashboard', '/drives', '/open-requests', '/request-blood', '/my-requests',
            '/donation-history', '/activity', '/my-profile'];

        foreach ($pages as $page) {
            $this->actingAs($donor)->get($page)->assertOk();
            $this->actingAs($plain)->get($page)->assertOk();
        }

        $this->actingAs($donor)->get('/my-requests')->assertSee('Rivera Hospital');
        $this->actingAs($donor)->get('/request-blood')->assertSee('Test Blood Bank')->assertSee('File a request');
        $this->actingAs($plain)->get('/dashboard')->assertSee('Become a donor');
    }

    public function test_help_a_request_leaves_out_your_own_requests_and_marks_the_ones_your_type_can_help(): void
    {
        $org = $this->organization();
        $donor = $this->donor('O-', 'approved');
        $this->bloodRequest($org, ['requester_id' => $donor->id, 'hospital_location' => 'My Own Hospital']);
        $this->bloodRequest($org, ['blood_type_needed' => 'AB+', 'hospital_location' => 'Other Hospital']);

        $this->actingAs($donor)->get('/open-requests')
            ->assertOk()
            ->assertSee('Other Hospital')
            ->assertDontSee('My Own Hospital')
            ->assertSee('Your type can help')
            ->assertSee('I can help');

        // An AB+ donor can only give to AB+; an O+ request is listed but not marked.
        $abDonor = $this->donor('AB+', 'approved');
        $this->bloodRequest($org, ['blood_type_needed' => 'O+', 'hospital_location' => 'Third Hospital']);
        $response = $this->actingAs($abDonor)->get('/open-requests')->assertOk()->assertSee('Third Hospital');
        $this->assertSame(['AB+'], $response->viewData('matchTypes'));
    }

    public function test_a_donor_can_give_again_three_months_after_their_last_donation(): void
    {
        $this->assertNull(UserDonationHistory::nextEligible(null));

        $recent = $this->donor()->donorProfile;
        $recent->update(['last_donation_date' => now()->localDate()->subDays(10)->toDateString()]);
        $next = UserDonationHistory::nextEligible($recent->fresh());
        $this->assertFalse($next['ready']);
        $this->assertGreaterThan(40, $next['days']);

        $old = $this->donor()->donorProfile;
        $old->update(['last_donation_date' => now()->localDate()->subDays(70)->toDateString()]);
        $this->assertFalse(UserDonationHistory::nextEligible($old->fresh())['ready']);

        $older = $this->donor()->donorProfile;
        $older->update(['last_donation_date' => now()->localDate()->subDays(95)->toDateString()]);
        $this->assertTrue(UserDonationHistory::nextEligible($older->fresh())['ready']);
    }

    // ---- Registration ----

    private function registration(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Juan Dela Cruz',
            'email' => 'juan@example.test',
            'phone' => '0917 123 4567',
            'city' => 'Panabo City',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'terms' => '1',
        ];
    }

    public function test_registration_saves_the_phone_and_city_and_tidies_what_was_typed(): void
    {
        $this->post('/register', $this->registration(['email' => '  Juan@Example.TEST ', 'phone' => '+63 917-123-4567']))
            ->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'juan@example.test')->firstOrFail();
        $this->assertSame('+639171234567', $user->phone);
        $this->assertSame('Panabo City', $user->city);
        $this->assertSame('requester', $user->role);
    }

    public function test_registration_refuses_an_email_that_already_has_an_account(): void
    {
        User::factory()->create(['email' => 'juan@example.test']);

        $this->post('/register', $this->registration(['email' => 'JUAN@example.test']))
            ->assertSessionHasErrors(['email' => "This email address can't be used for a new account. If it is yours, log in or reset your password."]);

        $this->assertSame(1, User::where('email', 'juan@example.test')->count());
        $this->assertGuest();
    }

    public function test_registration_refuses_weak_passwords_bad_phone_numbers_and_unaccepted_terms(): void
    {
        foreach (['password', 'Password', 'password1', 'PASSWORD1', 'Pass1'] as $weak) {
            $this->post('/register', $this->registration(['password' => $weak, 'password_confirmation' => $weak]))
                ->assertSessionHasErrors('password');
        }

        $this->post('/register', $this->registration(['phone' => '+1 (555) 000-0000']))->assertSessionHasErrors('phone');
        $this->post('/register', $this->registration(['phone' => '12345']))->assertSessionHasErrors('phone');
        $this->post('/register', $this->registration(['city' => '']))->assertSessionHasErrors('city');
        $this->post('/register', $this->registration(['terms' => null]))->assertSessionHasErrors('terms');

        $this->assertDatabaseCount('users', 0);

        // A phone number is optional.
        $this->post('/register', $this->registration(['phone' => '']))->assertSessionHasNoErrors();
        $this->assertNull(User::firstOrFail()->phone);
    }

    public function test_the_terms_and_privacy_pages_are_public(): void
    {
        $this->get('/terms')->assertOk()->assertSee('Terms of Service');
        $this->get('/privacy')->assertOk()->assertSee('Privacy Policy')->assertSee('Republic Act No. 10173');
        $this->get('/register')->assertOk()->assertSee(route('terms'))->assertSee(route('privacy'))->assertSee('0917 123 4567');
    }

    public function test_step_one_of_registration_can_ask_whether_an_email_is_taken(): void
    {
        User::factory()->create(['email' => 'taken@example.test']);

        $this->postJson('/register/check-email', ['email' => ' TAKEN@example.test '])->assertOk()->assertExactJson(['available' => false]);
        $this->postJson('/register/check-email', ['email' => 'free@example.test'])->assertOk()->assertExactJson(['available' => true]);
        $this->postJson('/register/check-email', ['email' => ''])->assertOk()->assertExactJson(['available' => false]);
    }

    public function test_forgot_password_answers_the_same_whether_or_not_the_email_has_an_account(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $known = $this->post('/forgot-password', ['email' => $user->email]);
        $unknown = $this->post('/forgot-password', ['email' => 'nobody@example.test']);

        $known->assertSessionHasNoErrors();
        $unknown->assertSessionHasNoErrors();
        $this->assertSame(session('status'), 'If an account exists for that email address, a password reset link has been sent to it.');
        $known->assertSessionHas('status', 'If an account exists for that email address, a password reset link has been sent to it.');
        $unknown->assertSessionHas('status', 'If an account exists for that email address, a password reset link has been sent to it.');

        // Only the real account is actually sent a link.
        Notification::assertSentTo($user, ResetPasswordNotification::class);
        Notification::assertCount(1);
    }

    public function test_the_reset_email_is_in_bloodlinks_words(): void
    {
        $user = User::factory()->create(['name' => 'Ana Cruz']);
        $mail = (new ResetPasswordNotification('token123'))->toMail($user);

        $this->assertSame('Reset your BloodLink password', $mail->subject);
        $this->assertSame('Hello Ana Cruz,', $mail->greeting);
        $this->assertStringContainsString('token123', $mail->actionUrl);
        $this->assertStringContainsString('60 minutes', implode(' ', $mail->outroLines));
    }

    public function test_a_mail_failure_on_forgot_password_gives_the_same_answer(): void
    {
        $user = User::factory()->create();
        Password::shouldReceive('sendResetLink')->once()->andThrow(new \RuntimeException('SMTP down'));

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'If an account exists for that email address, a password reset link has been sent to it.');
    }

    public function test_forgot_and_reset_password_are_rate_limited(): void
    {
        foreach (range(1, 6) as $i) {
            $this->post('/forgot-password', ['email' => "nobody{$i}@example.test"])->assertRedirect();
        }
        $this->post('/forgot-password', ['email' => 'nobody7@example.test'])->assertStatus(429);

        foreach (range(1, 6) as $i) {
            $this->post('/reset-password', ['token' => 'x', 'email' => 'a@example.test', 'password' => 'Password123', 'password_confirmation' => 'Password123']);
        }
        $this->post('/reset-password', ['token' => 'x', 'email' => 'a@example.test', 'password' => 'Password123', 'password_confirmation' => 'Password123'])->assertStatus(429);
    }

    public function test_a_password_reset_ends_every_session_and_is_audited(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        foreach ([[$user, 'theirs-1'], [$user, 'theirs-2'], [$other, 'someone-else']] as [$owner, $id]) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $owner->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => '', 'last_activity' => now()->timestamp]);
        }
        $token = Password::createToken($user);

        // The rule is enforced and named.
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertSessionHasErrors('password');
        $this->assertSame(2, DB::table('sessions')->where('user_id', $user->id)->count());

        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'Password123', 'password_confirmation' => 'Password123'])
            ->assertRedirect(route('login'));

        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());
        $this->assertSame(1, DB::table('sessions')->where('user_id', $other->id)->count());
        $this->assertTrue(AuditLog::where('action', 'Password Reset')->where('admin_id', $user->id)->where('by_system', false)->exists());

        // The login page shows the confirmation styled.
        $this->get(route('login'))->assertSee('alert alert-success', false);
    }

    // ---- Organization application ----

    private function orgRegistration(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Red Cross Obanap Chapter',
            'type' => 'ngo',
            'phone' => '0917 123 4567',
            'representative' => 'Kharl Gaybes',
            'position' => 'Medical Admin Facilitator',
            'city' => 'Panabo City',
            'latitude' => 7.3081,
            'longitude' => 125.6842,
            'has_blood_storage' => 'no',
            'verification_document' => UploadedFile::fake()->create('license.pdf', 100, 'application/pdf'),
            'account_name' => 'Kharl Gaybes',
            'account_email' => 'kharl@example.test',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'terms' => '1',
        ];
    }

    public function test_an_organization_registers_and_waits_on_its_application_page(): void
    {
        Storage::fake('local');

        $response = $this->post('/register/organization', $this->orgRegistration(['account_email' => ' Kharl@Example.TEST ', 'phone' => '(082) 123-4567']));

        $org = Organization::firstOrFail();
        $response->assertRedirect(route('organizations.show', $org));
        $this->assertSame('pending', $org->verification_status);
        $this->assertSame('0821234567', $org->phone);
        $this->assertSame('kharl@example.test', $org->user->email);

        // The application page is its home while it waits; the portal sends it back there.
        $this->actingAs($org->user)->get(route('organizations.show', $org))
            ->assertOk()->assertSee('Your application is being reviewed')->assertSee('Log out');
        $this->actingAs($org->user)->get('/organization/stock')->assertRedirect(route('organizations.show', $org));
        $this->actingAs($org->user)->post('/organization/drives', [])->assertForbidden();

        // Nobody else can open it.
        $this->actingAs(User::factory()->create())->get(route('organizations.show', $org))->assertForbidden();
    }

    public function test_organization_registration_refuses_a_duplicate_a_bad_phone_and_a_weak_password(): void
    {
        Storage::fake('local');
        Organization::create(['user_id' => User::factory()->create()->id, 'org_name' => 'Red Cross Obanap Chapter', 'org_type' => 'ngo', 'verification_status' => 'pending', 'city' => 'Panabo City']);

        $this->post('/register/organization', $this->orgRegistration())->assertSessionHasErrors('name');
        $this->post('/register/organization', $this->orgRegistration(['name' => 'Another Org', 'phone' => '+1 555 000 0000']))->assertSessionHasErrors('phone');
        $this->post('/register/organization', $this->orgRegistration(['name' => 'Another Org', 'password' => 'password', 'password_confirmation' => 'password']))->assertSessionHasErrors('password');

        $this->assertDatabaseCount('organizations', 1);
    }

    public function test_a_rejected_organization_sees_the_reason_and_can_resubmit(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $org = $this->organization('pending');

        $this->actingAs($admin)->post("/admin/organizations/{$org->id}/reject", ['note' => 'The license is expired.']);
        $this->assertSame('rejected', $org->fresh()->verification_status);

        $this->actingAs($org->user)->get(route('organizations.show', $org))
            ->assertOk()->assertSee('The license is expired.')->assertSee('Send for review again');

        $this->actingAs($org->user)->post("/organizations/{$org->id}/resubmit", [
            'verification_document' => UploadedFile::fake()->create('new-license.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('success');

        $org->refresh();
        $this->assertSame('pending', $org->verification_status);
        $this->assertNull($org->rejection_note);
        $this->assertNull($org->verified_by);
        Storage::disk('local')->assertExists($org->document_path);

        // Only a rejected application can be resubmitted, and only by its owner.
        $this->actingAs($org->user)->post("/organizations/{$org->id}/resubmit", [
            'verification_document' => UploadedFile::fake()->create('again.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('error');
        $this->actingAs(User::factory()->create())->post("/organizations/{$org->id}/resubmit", [])->assertForbidden();

        // Approval opens the portal.
        $this->actingAs($admin)->post("/admin/organizations/{$org->id}/approve");
        $this->actingAs($org->user)->get('/organization/dashboard')->assertOk();
        $this->actingAs($org->user)->get(route('organizations.show', $org))->assertSee('Go to your dashboard');
    }

    public function test_the_organization_owner_is_told_when_the_registration_is_rejected_or_approved(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $org = $this->organization('pending');

        $this->actingAs($admin)->post("/admin/organizations/{$org->id}/reject", ['note' => 'The license is expired.']);
        Notification::assertSentTo($org->user, OrganizationVerificationUpdated::class, function ($n) use ($org) {
            $data = $n->toArray($org->user);
            $mail = $n->toMail($org->user);

            return $data['event'] === 'rejected'
                && str_contains($data['subtitle'], 'The license is expired.')
                && $mail->actionUrl === route('organizations.show', $org);
        });

        $this->actingAs($admin)->post("/admin/organizations/{$org->id}/approve");
        Notification::assertSentTo($org->user, OrganizationVerificationUpdated::class, function ($n) use ($org) {
            return $n->toArray($org->user)['event'] === 'approved'
                && $n->toMail($org->user)->actionUrl === route('organization.dashboard');
        });
        Notification::assertSentToTimes($org->user, OrganizationVerificationUpdated::class, 2);

        // A repeated Approve (a double click) changes nothing and tells nobody again.
        $this->actingAs($admin)->post("/admin/organizations/{$org->id}/approve");
        Notification::assertSentToTimes($org->user, OrganizationVerificationUpdated::class, 2);

        // Once it has staff, a later decision reaches the whole team, not only the owner.
        $staff = User::factory()->create();
        OrganizationStaff::create(['organization_id' => $org->id, 'user_id' => $staff->id, 'role' => 'staff', 'added_by' => $org->user_id]);
        $this->actingAs($admin)->post("/admin/organizations/{$org->id}/reject", ['note' => 'License withdrawn.']);
        Notification::assertSentTo($staff, OrganizationVerificationUpdated::class);
        Notification::assertSentToTimes($org->user, OrganizationVerificationUpdated::class, 3);
    }

    public function test_travel_time_estimates_use_the_configured_assumptions_on_both_maps(): void
    {
        config(['blood.travel_estimate' => ['road_factor' => 1.5, 'speed_kmh' => 20]]);
        $this->organization();

        $this->actingAs(User::factory()->create())->get(route('ui.request-donation'))->assertOk()
            ->assertSee('{"road_factor":1.5,"speed_kmh":20}', false)
            ->assertSee('by car');
        auth()->logout();
        $this->get(route('find-drive'))->assertOk()->assertSee('{"road_factor":1.5,"speed_kmh":20}', false);
    }

    // ---- Telling donors that blood is needed ----

    private function cityDonor(string $type, string $city = 'Panabo City', array $profile = []): User
    {
        $user = $this->donor($type, $profile['verification_status'] ?? 'approved');
        $user->update(['city' => $city]);
        $user->donorProfile->update(array_diff_key($profile, ['verification_status' => 1]));

        return $user->fresh();
    }

    private function postRequest(Organization $org, User $requester, string $type, int $bags = 1): BloodRequest
    {
        Storage::fake('local');
        $this->actingAs($requester)->post('/my-requests', [
            'organization_id' => $org->id,
            'blood_type_needed' => $type,
            'units_needed' => $bags,
            'hospital_location' => 'Rivera Hospital',
            'city' => 'Panabo City',
            'expires_at' => now()->addDays(3)->toDateString(),
            'document' => UploadedFile::fake()->create('request.pdf', 20, 'application/pdf'),
        ]);

        return BloodRequest::latest('id')->firstOrFail();
    }

    public function test_matching_donors_nearby_are_told_once_when_the_blood_bank_is_short(): void
    {
        $org = $this->organization();
        $match = $this->cityDonor('O-');                     // O- can give to A+
        $alsoMatch = $this->cityDonor('A+', 'panabo city ');  // same city, different spelling
        $farAway = $this->cityDonor('A+', 'Davao City');
        $wrongType = $this->cityDonor('B+');
        $tooSoon = $this->cityDonor('A+', 'Panabo City', ['last_donation_date' => now()->localDate()->subMonth()->toDateString()]);
        $rejected = $this->cityDonor('A+', 'Panabo City', ['verification_status' => 'rejected']);
        $unavailable = $this->cityDonor('A+', 'Panabo City', ['is_available' => false]);
        $requester = $this->cityDonor('A+');                  // never told about their own request

        $request = $this->postRequest($org, $requester, 'A+');

        $told = fn (User $u) => $u->notifications()->where('type', DonorsNeeded::class)->count();
        $this->assertSame([1, 1], [$told($match), $told($alsoMatch)]);
        foreach ([$farAway, $wrongType, $tooSoon, $rejected, $unavailable, $requester] as $u) {
            $this->assertSame(0, $told($u), $u->donorProfile->blood_type.' '.$u->city);
        }
        $this->assertNotNull($request->fresh()->donors_alerted_at);
        $this->assertStringNotContainsString($requester->name, json_encode($match->notifications()->first()->data));

        // Waiting for stock later does not tell them a second time.
        $request->update(['priority_confirmed' => true, 'confirmed_urgency' => 'medium']);
        $this->actingAs($org->user)->post("/organization/requests/{$request->id}/dispatch");
        $this->assertSame('awaiting_stock', $request->fresh()->status);
        $this->assertSame(1, $told($match));
    }

    public function test_donors_are_not_alerted_while_the_blood_bank_has_enough_stock(): void
    {
        $org = $this->organization();
        $this->stock($org, 'A+', 2);
        $donor = $this->cityDonor('A+');

        $request = $this->postRequest($org, $this->cityDonor('O+'), 'A+', 2);

        $this->assertNull($request->donors_alerted_at);
        $this->assertSame(0, $donor->notifications()->count());
    }

    public function test_an_organization_can_call_donors_for_a_low_type_once_a_day(): void
    {
        $org = $this->organization();
        $donor = $this->cityDonor('B-');
        $other = $this->cityDonor('O-'); // could give, but a call restocks one exact type

        $this->actingAs($org->user)->get('/organization/stock')->assertOk()->assertSee('Call B- donors');

        $this->actingAs($org->user)->post(route('organization.stock.call-donors'), ['blood_type' => 'B-'])
            ->assertSessionHas('success');
        $this->assertSame(1, $donor->notifications()->where('type', DonorsNeeded::class)->count());
        $this->assertSame(0, $other->notifications()->count());
        $this->assertDatabaseHas('donor_calls', ['organization_id' => $org->id, 'blood_type' => 'B-', 'recipients' => 1]);

        // Too soon to call again.
        $this->actingAs($org->user)->post(route('organization.stock.call-donors'), ['blood_type' => 'B-'])->assertSessionHas('error');
        $this->assertSame(1, DonorCall::count());

        // A type with healthy stock cannot be called for.
        $this->stock($org, 'O+', 8);
        $this->actingAs($org->user)->post(route('organization.stock.call-donors'), ['blood_type' => 'O+'])->assertSessionHas('error');
        $this->assertSame(1, DonorCall::count());
    }

    public function test_a_member_who_just_gave_through_record_intake_is_not_called_again(): void
    {
        $org = $this->organization();
        $gave = $this->cityDonor('B-');
        $waiting = $this->cityDonor('B-');

        // One donor gave at the counter last week; staff record it as a registered member's bag.
        $collected = now()->localDate()->subDays(7)->toDateString();
        $this->actingAs($org->user)->post('/organization/stock/intake', [
            'blood_type' => 'B-', 'units' => 1, 'source' => 'drive', 'reference_id' => $gave->id, 'collected_on' => $collected,
        ])->assertSessionHasNoErrors();
        $this->assertSame($collected, $gave->donorProfile->fresh()->last_donation_date->toDateString());

        // B- is still low, so donors are called: only the one who has not just given is told.
        $this->actingAs($org->user)->post(route('organization.stock.call-donors'), ['blood_type' => 'B-'])->assertSessionHas('success');
        $this->assertSame(0, $gave->notifications()->where('type', DonorsNeeded::class)->count());
        $this->assertSame(1, $waiting->notifications()->where('type', DonorsNeeded::class)->count());

        // An older bag recorded later never moves the date backwards.
        $this->actingAs($org->user)->post('/organization/stock/intake', [
            'blood_type' => 'B-', 'units' => 1, 'source' => 'drive', 'reference_id' => $gave->id,
            'collected_on' => now()->localDate()->subDays(20)->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->assertSame($collected, $gave->donorProfile->fresh()->last_donation_date->toDateString());
    }

    public function test_record_intake_from_a_member_is_a_donation_in_their_history(): void
    {
        $org = $this->organization();
        $donor = $this->cityDonor('B-');
        $collected = now()->localDate()->subDays(3)->toDateString();

        $this->actingAs($org->user)->post('/organization/stock/intake', [
            'blood_type' => 'B-', 'units' => 1, 'source' => 'drive', 'reference_id' => $donor->id, 'collected_on' => $collected,
        ])->assertSessionHasNoErrors();

        // One donation row, tied to the organization rather than a request, and the bag points to it.
        $donation = Donation::where('donor_id', $donor->id)->sole();
        $this->assertNull($donation->blood_request_id);
        $this->assertSame($org->id, $donation->organization_id);
        $this->assertSame($collected, $donation->donation_date->toDateString());
        $this->assertSame(1, (int) $donation->units);
        $bag = BloodUnit::where('donor_id', $donor->id)->sole();
        $this->assertSame($donation->id, $bag->donation_id);
        $this->assertSame('Given by a registered member', TraceController::history($bag)[0]['title']);

        // The donor's history, dashboard count and certificate all include it.
        $row = UserDonationHistory::forUser($donor)->sole();
        $this->assertSame('At a facility', $row['kind']);
        $this->assertSame($org->org_name, $row['org']);
        $this->actingAs($donor)->get(route('ui.donation-history'))->assertOk()->assertSee($org->org_name);
        $this->actingAs($donor)->get(route('ui.donation-certificate', ['kind' => 'request', 'id' => $donation->id]))->assertOk();

        // They are thanked, and the notice opens their history.
        $notice = $donor->notifications()->where('type', DonationRecorded::class)->sole();
        $this->assertSame(route('ui.donation-history'), MemberNotificationLink::for($notice));

        // A member gives one bag per donation; walk-ins and transfers are not anyone's donation.
        $this->actingAs($org->user)->post('/organization/stock/intake', [
            'blood_type' => 'B-', 'units' => 2, 'source' => 'drive', 'reference_id' => $donor->id,
        ])->assertSessionHasErrors('units');
        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'B-', 'units' => 3, 'source' => 'walk_in'])->assertSessionHasNoErrors();
        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'B-', 'units' => 2, 'source' => 'transfer', 'transfer_from' => 'City Hospital'])->assertSessionHasNoErrors();
        $this->assertSame(1, Donation::count());
    }

    public function test_notifications_are_emailed_unless_the_person_turns_it_off(): void
    {
        $org = $this->organization();
        $member = User::factory()->create();
        $notice = new DonorsNeeded($org, 'O+');

        $this->assertSame(['database', 'mail'], $notice->via($member));
        $mail = $notice->toMail($member);
        $this->assertSame("{$org->org_name} is running low on O+ blood.", $mail->subject);
        $this->assertSame(route('ui.findDonationDrive'), $mail->actionUrl);

        $this->actingAs($member)->patch(route('profile.notifications.update'), ['email_notifications' => '0'])
            ->assertSessionHas('status', 'notifications-updated');
        $this->assertSame(['database'], $notice->via($member->fresh()));

        // Every notification the app sends can go by email.
        $this->assertSame(['database', 'mail'], (new DriveReminder(DonationDrive::create([
            'organization_id' => $org->id, 'title' => 'Drive', 'city' => 'Panabo City', 'date' => now()->addDay()->toDateString(),
            'start_time' => '08:00', 'end_time' => '12:00', 'status' => 'upcoming',
        ])))->via(User::factory()->create()));
    }

    public function test_a_request_waiting_for_stock_lists_other_blood_banks_that_have_the_type(): void
    {
        $org = $this->organization();
        $org->update(['latitude' => 7.30, 'longitude' => 125.68]);
        $near = $this->organization();
        $near->update(['org_name' => 'Near Bank', 'latitude' => 7.32, 'longitude' => 125.68]);
        $far = $this->organization();
        $far->update(['org_name' => 'Far Bank', 'latitude' => 7.60, 'longitude' => 125.68]);
        $empty = $this->organization();
        $empty->update(['org_name' => 'Empty Bank', 'latitude' => 7.31, 'longitude' => 125.68]);
        $this->stock($near, 'AB-', 1);
        $this->stock($far, 'AB-', 4);

        $requester = User::factory()->create();
        $request = $this->bloodRequest($org, ['requester_id' => $requester->id, 'blood_type_needed' => 'AB-', 'status' => 'awaiting_stock']);

        $mine = $this->actingAs($requester)->get('/my-requests')->assertOk()->viewData('requests')->first();
        $this->assertSame(['Near Bank', 'Far Bank'], array_column($mine['alternatives'], 'name'));
        $this->assertSame(1, $mine['alternatives'][0]['bags']);
        $this->assertSame('2.2 km', $mine['alternatives'][0]['distance']);
        $this->assertSame('7 min', $mine['alternatives'][0]['drive']);

        $this->actingAs($org->user)->get("/organization/requests/{$request->id}")->assertOk()
            ->assertSee('Nearby Facilities With AB- In Stock')->assertSee('Near Bank')->assertDontSee('Empty Bank');

        // Only while waiting for stock.
        $request->update(['status' => 'open']);
        $this->assertSame([], $this->actingAs($requester)->get('/my-requests')->viewData('requests')->first()['alternatives']);
    }

    // ---- Drive check-in by QR code ----

    public function test_a_member_gets_a_lasting_check_in_code_shown_as_a_qr_code(): void
    {
        $donor = $this->donor('O+', 'approved');
        $code = $donor->checkinCode();

        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{10}$/', $code);
        $this->assertSame($code, $donor->fresh()->checkinCode());

        $this->actingAs($donor)->get(route('donors.show', $donor->donorProfile))->assertOk()
            ->assertSee('data-qr="'.route('organization.checkin', $code).'"', false)
            ->assertSee(implode('-', str_split($code, 5)));

        // A member signed up for a drive sees the same code on the drive's page.
        $drive = DonationDrive::create([
            'organization_id' => $this->organization()->id, 'title' => 'Mall Drive', 'city' => 'Panabo City',
            'date' => now()->localDate()->addDays(3)->toDateString(), 'start_time' => '08:00', 'end_time' => '15:00', 'status' => 'upcoming',
        ]);
        $this->actingAs($donor)->get(route('ui.donationDriveDetails', $drive))->assertDontSee('data-qr=', false);
        $this->actingAs($donor)->post(route('ui.drives.signup', $drive));
        $this->actingAs($donor)->get(route('ui.donationDriveDetails', $drive))->assertSee('data-qr="'.route('organization.checkin', $code).'"', false);
    }

    public function test_staff_check_in_a_member_by_code_and_log_one_bag_at_todays_drive(): void
    {
        $org = $this->organization();
        $drive = DonationDrive::create([
            'organization_id' => $org->id, 'title' => 'Plaza Drive', 'city' => 'Panabo City',
            'date' => now()->localDate()->toDateString(), 'start_time' => '08:00', 'end_time' => '15:00', 'status' => 'ongoing',
        ]);
        $donor = $this->donor('A-', 'approved');
        $code = $donor->checkinCode();

        // Dashes, spaces and lower case are forgiven.
        $this->actingAs($org->user)->get(route('organization.checkin', ['code' => strtolower(substr($code, 0, 5)).'-'.substr($code, 5)]))
            ->assertOk()->assertSee($donor->name)->assertSee('Plaza Drive')->assertSee('Log 1 bag');

        $this->actingAs($org->user)->post(route('organization.drives.log', $drive), [
            'donor_id' => $donor->id, 'blood_type' => 'A-', 'attended' => 1,
        ]);
        $this->assertSame(1, DriveDonation::where('donor_id', $donor->id)->value('units_donated'));
        $this->actingAs($org->user)->get(route('organization.checkin', $code))->assertSee('Donation logged');

        // Unknown codes and non-member accounts are not found.
        $this->actingAs($org->user)->get(route('organization.checkin', 'ZZZZZZZZZZ'))->assertSee('No donor has that code');
        $this->actingAs($org->user)->get(route('organization.checkin', $this->organization()->user->checkinCode()))->assertSee('No donor has that code');

        // Only organization staff can open the page.
        $this->actingAs($this->donor())->get(route('organization.checkin', $code))->assertForbidden();
        $this->assertSame(0, DriveDonation::where('donor_id', '!=', $donor->id)->count());
    }

    // ---- CSV exports ----

    public function test_an_organization_exports_its_own_records_as_csv(): void
    {
        $org = $this->organization();
        $requester = User::factory()->create(['name' => '=HYPERLINK("http://evil")']);
        $this->bloodRequest($org, ['requester_id' => $requester->id, 'blood_type_needed' => 'B+']);
        $this->bloodRequest($this->organization(), ['hospital_location' => 'Someone Else Hospital']);

        $response = $this->actingAs($org->user)->get(route('organization.exports.requests'))->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF".'Request,Posted,Requester', $csv);
        $this->assertStringContainsString('B+', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);           // never runs as a formula
        $this->assertStringNotContainsString('Someone Else Hospital', $csv);
        $this->assertSame(1, AuditLog::where('action', 'Data Exported')->count());

        $this->stock($org, 'O+', 1);
        StockMovement::create(['organization_id' => $org->id, 'blood_type' => 'O+', 'type' => 'INTAKE', 'change' => 1, 'reference' => 'walk in']);
        $this->assertStringContainsString('INTAKE,O+,1', $this->actingAs($org->user)->get(route('organization.exports.movements'))->streamedContent());

        $drive = DonationDrive::create([
            'organization_id' => $org->id, 'title' => 'Drive', 'city' => 'Panabo City',
            'date' => now()->localDate()->toDateString(), 'start_time' => '08:00', 'end_time' => '15:00', 'status' => 'ongoing',
        ]);
        $donor = $this->donor('AB+');
        $this->actingAs($org->user)->post(route('organization.drives.log', $drive), ['donor_id' => $donor->id, 'blood_type' => 'AB+', 'attended' => 1]);
        $bag = BloodUnit::where('donor_id', $donor->id)->value('unit_number');
        $lines = array_map('str_getcsv', array_filter(explode('
', $this->actingAs($org->user)->get(route('organization.exports.drive', $drive))->streamedContent())));
        $this->assertSame([$donor->name, 'AB+', '1', 'Attended', $bag], array_slice($lines[1], 0, 5));

        // Another organization's drive cannot be exported.
        $this->actingAs($this->organization()->user)->get(route('organization.exports.drive', $drive))->assertForbidden();
    }

    public function test_admin_exports_are_admin_only_and_leave_out_the_requester(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $requester = User::factory()->create(['name' => 'Private Person']);
        $org = $this->organization();
        $this->bloodRequest($org, ['requester_id' => $requester->id]);

        $csv = $this->actingAs($admin)->get(route('admin.exports.requests'))->assertOk()->streamedContent();
        $this->assertStringContainsString($org->org_name, $csv);
        $this->assertStringNotContainsString('Private Person', $csv);
        $this->assertStringContainsString($org->org_name, $this->actingAs($admin)->get(route('admin.exports.organizations'))->streamedContent());

        $this->actingAs($org->user)->get(route('admin.exports.requests'))->assertNotFound();
    }

    // ---- Appearance settings ----

    public function test_appearance_settings_are_saved_and_applied_to_every_portal(): void
    {
        $member = User::factory()->create();

        // Defaults: dark crimson sidebar, normal text, full motion, normal contrast.
        $this->actingAs($member)->get('/dashboard')->assertOk()
            ->assertSee('data-text-size="normal" data-sidebar="dark_crimson" data-motion="full" data-contrast="normal"', false);

        $this->actingAs($member)->get(route('profile.edit'))->assertOk()->assertSee('Appearance')->assertSee('Reduce motion');

        $this->actingAs($member)->patch(route('profile.appearance.update'), [
            'text_size' => 'larger', 'sidebar_theme' => 'charcoal', 'reduce_motion' => '1', 'high_contrast' => '1',
        ])->assertRedirect(route('profile.edit'))->assertSessionHas('status', 'appearance-updated');

        $member->refresh();
        $this->assertSame(['larger', 'charcoal', true, true], [$member->text_size, $member->sidebar_theme, $member->reduce_motion, $member->high_contrast]);
        $this->actingAs($member)->get('/dashboard')
            ->assertSee('data-text-size="larger" data-sidebar="charcoal" data-motion="reduce" data-contrast="high"', false);

        // Unticked switches send 0 and turn the option off again.
        $this->actingAs($member)->patch(route('profile.appearance.update'), [
            'text_size' => 'normal', 'sidebar_theme' => 'crimson', 'reduce_motion' => '0', 'high_contrast' => '0',
        ]);
        $this->assertFalse($member->fresh()->reduce_motion);

        // The organization and admin portals use the same settings.
        $org = $this->organization();
        $org->user->update(['sidebar_theme' => 'crimson']);
        $this->actingAs($org->user)->get('/organization/dashboard')->assertSee('data-sidebar="crimson"', false);
        $admin = User::factory()->create(['role' => 'admin', 'text_size' => 'large']);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee('data-text-size="large"', false);
    }

    public function test_appearance_settings_refuse_values_outside_the_lists(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)->patch(route('profile.appearance.update'), [
            'text_size' => 'huge', 'sidebar_theme' => 'neon', 'reduce_motion' => 'maybe',
        ])->assertSessionHasErrors(['text_size', 'sidebar_theme', 'reduce_motion']);

        $this->assertSame('normal', $member->fresh()->text_size);
        $this->assertSame('', Appearance::attributes(null));
    }

    // ---- Profile pictures and moved addresses ----

    public function test_a_user_can_upload_replace_and_remove_a_profile_picture(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)->post('/profile/avatar', ['avatar' => UploadedFile::fake()->image('me.jpg', 300, 300)])
            ->assertSessionHas('status', 'avatar-updated');

        $first = $user->fresh()->avatar_path;
        Storage::disk('local')->assertExists($first);
        $this->actingAs($user)->get("/avatars/{$user->id}")->assertOk();
        $this->actingAs($user)->get('/my-profile')->assertOk()->assertSee("/avatars/{$user->id}", false);

        // Replacing removes the old file.
        $this->actingAs($user)->post('/profile/avatar', ['avatar' => UploadedFile::fake()->image('new.png', 300, 300)]);
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($user->fresh()->avatar_path);

        $this->actingAs($user)->delete('/profile/avatar')->assertSessionHas('status', 'avatar-removed');
        $this->assertNull($user->fresh()->avatar_path);
        $this->assertCount(0, Storage::disk('local')->files('avatars'));
    }

    public function test_profile_pictures_are_checked_and_are_not_shown_to_other_members(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)->post('/profile/avatar', ['avatar' => UploadedFile::fake()->create('notes.pdf', 50, 'application/pdf')])->assertSessionHasErrors('avatar');
        $this->actingAs($user)->post('/profile/avatar', ['avatar' => UploadedFile::fake()->image('tiny.png', 20, 20)])->assertSessionHasErrors('avatar');
        $this->actingAs($user)->post('/profile/avatar', ['avatar' => UploadedFile::fake()->image('big.jpg', 300, 300)->size(3000)])->assertSessionHasErrors('avatar');
        $this->assertNull($user->fresh()->avatar_path);

        $this->actingAs($user)->post('/profile/avatar', ['avatar' => UploadedFile::fake()->image('me.jpg', 300, 300)]);

        $this->actingAs(User::factory()->create())->get("/avatars/{$user->id}")->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get("/avatars/{$user->id}")->assertOk();
        $this->actingAs($this->organization()->user)->get("/avatars/{$user->id}")->assertOk();

        // An organization that is not approved yet, or was rejected, cannot see anyone's picture.
        $this->actingAs($this->organization('pending')->user)->get("/avatars/{$user->id}")->assertForbidden();
        $this->actingAs($this->organization('rejected')->user)->get("/avatars/{$user->id}")->assertForbidden();

        // Signed out, nobody gets it.
        auth()->logout();
        $this->get("/avatars/{$user->id}")->assertRedirect('/login');
    }

    public function test_seeders_with_known_passwords_refuse_to_run_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        (new DatabaseSeeder)->run();
        (new DemoSeeder)->run();

        $this->assertFalse(User::where('email', 'test@example.com')->exists());
        $this->assertFalse(User::where('email', 'like', '%@bloodlink.demo')->exists());
    }

    public function test_pages_that_moved_redirect_from_their_old_addresses(): void
    {
        $moved = [
            '/ui/findDonationDrive' => '/drives',
            '/ui/donation-drives/7' => '/drives/7',
            '/ui/request-donation' => '/request-blood',
            '/ui/my-requests' => '/my-requests',
            '/ui/donation-history' => '/donation-history',
            '/ui/activity-log' => '/activity',
            '/ui/profile' => '/my-profile',
            '/requests' => '/open-requests',
            '/auth/registerOrganization' => '/register/organization',
            '/organization/blood-stock' => '/organization/stock',
            '/organization/donation-drive/7' => '/organization/drives/7',
            '/organization/drive-report' => '/organization/reports',
        ];

        foreach ($moved as $old => $new) {
            $this->get($old)->assertStatus(301)->assertRedirect($new);
        }

        $this->get('/register/organization')->assertOk();
    }

    public function test_a_donor_can_only_offer_on_requests_their_blood_type_can_help(): void
    {
        $org = $this->organization();
        $needsA = $this->bloodRequest($org, ['blood_type_needed' => 'A+', 'hospital_location' => 'Needs A Hospital']);
        $needsAB = $this->bloodRequest($org, ['blood_type_needed' => 'AB+', 'hospital_location' => 'Needs AB Hospital']);
        $bPositive = $this->donor('B+', 'approved');

        // B+ cannot give to A+: no button, and a forged post is refused.
        $page = $this->actingAs($bPositive)->get('/open-requests')->assertOk()->assertSee('Not a match for your B+');
        $this->assertSame('Needs AB Hospital', $page->viewData('requests')->first()->hospital_location);
        $this->actingAs($bPositive)->post("/open-requests/{$needsA->id}/respond")->assertSessionHas('error');
        $this->assertDatabaseCount('responses', 0);

        // B+ can give to AB+.
        $this->actingAs($bPositive)->post("/open-requests/{$needsAB->id}/respond")->assertSessionHas('success');
        $this->assertDatabaseHas('responses', ['blood_request_id' => $needsAB->id, 'donor_id' => $bPositive->id]);

        // O- gives to everyone; AB+ only to AB+.
        $this->assertTrue(BloodCompatibility::canGive('O-', 'AB+'));
        $this->assertFalse(BloodCompatibility::canGive('AB+', 'O-'));
        $this->assertSame(['O-', 'O+', 'A-', 'A+'], BloodCompatibility::donorsFor('A+'));
        $this->assertSame(['O-'], BloodCompatibility::donorsFor('O-'));
    }

    public function test_the_public_pages_load_and_the_finder_links_each_drive_to_its_sign_up_page(): void
    {
        $drive = $this->drive($this->organization(), ['max_signups' => 20, 'address' => 'Covered Court, Purok 3']);
        $drive->setBloodTypes(['O-']);

        foreach (['/', '/about', '/faq'] as $page) {
            $this->get($page)->assertOk()->assertSee('css/site.css', false);
        }

        // The home hero's blood bags only show stock (they are not links), and the strip counts the upcoming drive
        $this->get('/')
            ->assertDontSee(route('find-drive', ['type' => 'O+']), false)
            ->assertDontSee(route('find-drive', ['type' => 'AB-']), false)
            ->assertViewHas('stats', fn ($stats) => $stats['upcomingDrives'] === 1);

        $this->get('/find-drive')->assertOk()
            ->assertSee('Barangay Drive')
            ->assertSee('Covered Court, Purok 3')
            ->assertSee('"types":["O-"]', false)
            ->assertSee('"spots":20', false)
            ->assertSee(str_replace('/', '\/', route('ui.donationDriveDetails', ['drive' => '__ID__'])), false);
        $this->assertTrue(str_ends_with(route('ui.donationDriveDetails', $drive), '/drives/'.$drive->id));
    }

    public function test_a_guest_who_picks_a_drive_returns_to_it_after_logging_in(): void
    {
        $drive = $this->drive($this->organization());
        $member = User::factory()->create(['password' => bcrypt('Password123')]);

        $this->get(route('ui.donationDriveDetails', $drive))->assertRedirect(route('login'));
        $this->post('/login', ['email' => $member->email, 'password' => 'Password123'])
            ->assertRedirect(route('ui.donationDriveDetails', $drive));
    }

    public function test_login_ignores_a_saved_address_that_belongs_to_another_portal(): void
    {
        // Any page asked for before signing in is opened afterwards (see the drive test above), except
        // one under /admin or /organization when the account belongs to another portal.
        $member = User::factory()->create(['password' => bcrypt('Password123')]);

        $this->get('/organization/dashboard')->assertRedirect(route('login'));
        $this->post('/login', ['email' => $member->email, 'password' => 'Password123'])
            ->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_the_support_email_and_footer_links_come_from_settings_and_hide_when_empty(): void
    {
        config([
            'services.support_email' => 'help@bloodlink.test',
            'services.social.facebook' => 'https://www.facebook.com/bloodlink.test',
            'services.social.twitter' => null,
            'services.social.instagram' => null,
        ]);

        foreach (['/faq', '/privacy', '/terms'] as $page) {
            $this->get($page)->assertOk()
                ->assertSee('mailto:help@bloodlink.test', false)
                ->assertDontSee('BLOODLINK.example', false);
        }
        $this->get('/')->assertOk()
            ->assertSee('https://www.facebook.com/bloodlink.test', false)
            ->assertDontSee('BloodLink on Twitter', false)
            ->assertDontSee('BloodLink on Instagram', false);

        // With nothing set, no page shows a mail link or a made-up address, and the legal pages say so.
        config(['services.support_email' => null, 'services.social.facebook' => null]);

        foreach (['/faq', '/privacy', '/terms'] as $page) {
            $this->get($page)->assertOk()
                ->assertDontSee('mailto:', false)
                ->assertDontSee('BLOODLINK.example', false);
        }
        $this->get('/privacy')->assertSee('has not published a support address yet');
        $this->get('/')->assertDontSee('BloodLink on Facebook', false);
    }

    // ---- A ledger form sent twice ----

    public function test_a_stock_form_sent_twice_changes_the_ledger_once(): void
    {
        $org = $this->organization();
        $staff = $org->user;

        // Record intake, sent again (no answer came back, or a resend): one batch of bags, and the repeat says so.
        $intake = ['blood_type' => 'O+', 'units' => 3, 'submit_once' => (string) Str::uuid()];
        $this->actingAs($staff)->post('/organization/stock/intake', $intake)->assertSessionHasNoErrors();
        $message = session('success');
        $this->actingAs($staff)->post('/organization/stock/intake', $intake)->assertSessionHas('success', 'Already saved, so nothing was recorded twice. '.$message);
        $this->assertSame(3, $this->unitsAvailable($org, 'O+'));
        $this->assertSame(3, $this->counter($org, 'O+'));
        $this->assertSame(1, StockMovement::where('organization_id', $org->id)->where('type', 'INTAKE')->count());

        // A new form (new token) records again, as a deliberate second batch should.
        $this->actingAs($staff)->post('/organization/stock/intake', ['blood_type' => 'O+', 'units' => 1, 'submit_once' => (string) Str::uuid()]);
        $this->assertSame(4, $this->unitsAvailable($org, 'O+'));

        // Log dispatch, sent twice: two bags leave, not four.
        $dispatch = ['blood_type' => 'O+', 'units' => 2, 'reason' => 'hospital_order', 'submit_once' => (string) Str::uuid()];
        $this->actingAs($staff)->post('/organization/stock/dispatch', $dispatch)->assertSessionHas('success');
        $this->actingAs($staff)->post('/organization/stock/dispatch', $dispatch)->assertSessionHas('success')->assertSessionHas('stock_tab', 'dispatch');
        $this->assertSame(2, $this->unitsAvailable($org, 'O+'));
        $this->assertSame(2, $this->counter($org, 'O+'));

        // The stock page gives every ledger form its own token: intake, one per quick-add type, and dispatch.
        $page = $this->actingAs($staff)->get(route('organization.stock.index'))->assertOk()->getContent();
        preg_match_all('/name="submit_once" value="([^"]+)"/', $page, $tokens);
        $this->assertCount(10, array_unique($tokens[1]));
    }

    public function test_a_stock_form_that_was_refused_can_be_sent_again(): void
    {
        $org = $this->organization();
        $this->stock($org, 'A+', 1);

        // Not enough bags: refused, and the token is freed rather than spent.
        $dispatch = ['blood_type' => 'A+', 'units' => 2, 'reason' => 'hospital_order', 'submit_once' => (string) Str::uuid()];
        $this->actingAs($org->user)->post('/organization/stock/dispatch', $dispatch)->assertSessionHas('error');
        $this->assertSame(1, $this->unitsAvailable($org, 'A+'));

        // Once the bags are there, the same form goes through.
        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'A+', 'units' => 2]);
        $this->actingAs($org->user)->post('/organization/stock/dispatch', $dispatch)->assertSessionHas('success');
        $this->assertSame(1, $this->unitsAvailable($org, 'A+'));

        // The same for an intake the rules refuse after the form is checked.
        $intake = ['blood_type' => 'B+', 'units' => 1, 'collected_on' => now()->subDays(200)->toDateString(), 'submit_once' => (string) Str::uuid()];
        $this->actingAs($org->user)->post('/organization/stock/intake', $intake)->assertSessionHasErrors('expires_at');
        $this->actingAs($org->user)->post('/organization/stock/intake', ['collected_on' => now()->toDateString()] + $intake)->assertSessionHasNoErrors();
        $this->assertSame(1, $this->unitsAvailable($org, 'B+'));
    }

    public function test_a_changed_form_with_a_used_token_is_recorded_as_new(): void
    {
        $org = $this->organization();
        $token = (string) Str::uuid();

        // Staff send two O+ bags, no answer comes back, they change the form on the same page and send it.
        // It is a different batch, so dropping it as a repeat would lose stock without saying so.
        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'O+', 'units' => 2, 'submit_once' => $token]);
        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'A+', 'units' => 1, 'submit_once' => $token]);

        $this->assertSame(2, $this->unitsAvailable($org, 'O+'));
        $this->assertSame(1, $this->unitsAvailable($org, 'A+'));
    }

    public function test_logging_a_donation_names_the_bag_it_added(): void
    {
        $org = $this->organization();
        $drive = DonationDrive::create([
            'organization_id' => $org->id, 'title' => 'Plaza Drive', 'city' => 'Panabo City',
            'date' => now()->localDate()->toDateString(), 'start_time' => '08:00', 'end_time' => '15:00', 'status' => 'ongoing',
        ]);
        $year = now()->toDisplay()->format('Y');

        // The check-in page and the drive page show this message, so staff can label the bag at once.
        $this->actingAs($org->user)->post(route('organization.drives.log', $drive), ['blood_type' => 'O+', 'attended' => 1, 'walk_in_name' => 'Maria Santos'])
            ->assertSessionHas('success', "Donation logged. Bag BL-{$org->id}-{$year}-000001 is now in stock.");

        // A no-show adds no bag, so there is none to name.
        $this->actingAs($org->user)->post(route('organization.drives.log', $drive), ['blood_type' => 'A+', 'attended' => 0, 'walk_in_name' => 'Jose Cruz'])
            ->assertSessionHas('success', 'Donation logged.');
    }

    public function test_a_walk_in_donation_sent_twice_is_logged_once(): void
    {
        $org = $this->organization();
        $drive = DonationDrive::create([
            'organization_id' => $org->id, 'title' => 'Plaza Drive', 'city' => 'Panabo City',
            'date' => now()->localDate()->toDateString(), 'start_time' => '08:00', 'end_time' => '15:00', 'status' => 'ongoing',
        ]);
        $url = route('organization.drives.log', $drive);
        $walkIn = ['blood_type' => 'O+', 'attended' => 1, 'walk_in_name' => 'Maria Santos', 'submit_once' => (string) Str::uuid()];

        $logged = 'Donation logged. Bag BL-'.$org->id.'-'.now()->toDisplay()->format('Y').'-000001 is now in stock.';
        $this->actingAs($org->user)->post($url, $walkIn)->assertSessionHas('success', $logged);
        $this->actingAs($org->user)->post($url, $walkIn)->assertSessionHas('success', 'Already saved, so nothing was recorded twice. '.$logged);
        $this->assertSame(1, DriveDonation::where('drive_id', $drive->id)->count());
        $this->assertSame(1, $this->unitsAvailable($org, 'O+'));
        $this->assertSame(1, $this->counter($org, 'O+'));

        // The next walk-in is logged from a freshly loaded form, so the same details count again.
        $this->actingAs($org->user)->post($url, ['submit_once' => (string) Str::uuid()] + $walkIn);
        $this->assertSame(2, $this->unitsAvailable($org, 'O+'));

        $this->actingAs($org->user)->get(route('organization.drives.show', $drive))->assertOk()->assertSee('name="submit_once"', false);
    }

    public function test_a_refused_drive_donation_can_be_sent_again(): void
    {
        $org = $this->organization();
        $drive = DonationDrive::create([
            'organization_id' => $org->id, 'title' => 'Plaza Drive', 'city' => 'Panabo City',
            'date' => now()->localDate()->toDateString(), 'start_time' => '08:00', 'end_time' => '15:00', 'status' => 'ongoing',
        ]);
        $other = $this->organization();
        $form = ['blood_type' => 'A+', 'attended' => 1, 'donor_id' => $other->user_id, 'submit_once' => (string) Str::uuid()];

        // Refused while the account is not a member, and the token is freed rather than spent.
        $this->actingAs($org->user)->post(route('organization.drives.log', $drive), $form)->assertSessionHasErrors('donor_id');
        $other->delete();
        $this->actingAs($org->user)->post(route('organization.drives.log', $drive), $form)
            ->assertSessionHas('success', 'Donation logged. Bag BL-'.$org->id.'-'.now()->toDisplay()->format('Y').'-000001 is now in stock.');
        $this->assertSame(1, $this->unitsAvailable($org, 'A+'));
    }

    public function test_two_sends_at_once_record_one_donation_for_a_response(): void
    {
        $org = $this->organization();
        $donor = $this->donor('O+');
        $request = $this->bloodRequest($org);
        $response = Response::create(['blood_request_id' => $request->id, 'donor_id' => $donor->id, 'status' => 'confirmed']);

        // The other send saves its donation after this one passed the first check and before it writes.
        $raced = false;
        Event::listen(TransactionBeginning::class, function () use (&$raced, $org, $request, $donor) {
            if ($raced) {
                return;
            }
            $raced = true;
            Donation::create([
                'donor_id' => $donor->id,
                'blood_request_id' => $request->id,
                'organization_id' => $org->id,
                'blood_type' => 'O+',
                'units' => 1,
                'donation_date' => now()->localDate()->toDateString(),
                'location' => $org->org_name,
            ]);
        });

        $this->actingAs($org->user)
            ->post("/organization/requests/{$request->id}/responses/{$response->id}/donation", ['blood_type' => 'O+'])
            ->assertSessionHas('error', 'A donation has already been recorded for this donor.');

        $this->assertTrue($raced);
        $this->assertSame(1, Donation::where('blood_request_id', $request->id)->count());
        $this->assertSame(0, $this->unitsAvailable($org, 'O+'));
    }

    public function test_administrators_are_told_when_an_organization_applies_and_when_it_resubmits(): void
    {
        Storage::fake('local');
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create();

        $this->post('/register/organization', $this->orgRegistration());
        $org = Organization::firstOrFail();

        Notification::assertSentToTimes($admin, ReviewWaiting::class, 1);
        Notification::assertNotSentTo($member, ReviewWaiting::class);

        $org->update(['verification_status' => 'rejected', 'rejection_note' => 'Unreadable.']);
        $this->actingAs($org->user)->post("/organizations/{$org->id}/resubmit", [
            'verification_document' => UploadedFile::fake()->create('new.pdf', 100, 'application/pdf'),
        ]);

        Notification::assertSentToTimes($admin, ReviewWaiting::class, 2);
    }

    public function test_administrators_are_told_when_a_donor_card_is_submitted(): void
    {
        Storage::fake('local');
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create();

        $this->actingAs($member)->post('/become-donor', [
            'blood_type' => 'A+',
            'id_document' => UploadedFile::fake()->create('card.pdf', 20, 'application/pdf'),
        ]);

        Notification::assertSentTo($admin, ReviewWaiting::class, function (ReviewWaiting $n) use ($admin) {
            $data = $n->toArray($admin);

            return str_contains($data['title'], 'donor card') && $data['review'] === 'donors';
        });
    }

    public function test_the_review_queue_shows_the_longest_waiting_first_and_flags_two_days(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        foreach ([9, 4, 3, 1, 0] as $i => $daysAgo) {
            $org = $this->organization('pending');
            $org->forceFill(['org_name' => "Applicant {$daysAgo} days", 'created_at' => now()->subDays($daysAgo)->subHour()])->save();
        }

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('Applicant 9 days')
            ->assertDontSee('Applicant 0 days')
            ->assertSeeInOrder(['Applicant 9 days', 'Applicant 4 days', 'Applicant 3 days', 'Applicant 1 days'])
            ->assertSee('Waiting over 2 days');
    }

    public function test_a_donor_whose_card_waits_is_told_they_can_already_give(): void
    {
        $donor = $this->donor('O+', 'pending');
        $page = $this->actingAs($donor)->get(route('donors.show', $donor->donorProfile));

        $page->assertOk()->assertSee('You do not have to wait to give');

        // Only the donor is told; staff looking at the same card are not.
        $org = $this->organization();
        $this->actingAs($org->user)->get(route('donors.show', $donor->donorProfile))
            ->assertDontSee('You do not have to wait to give');
    }
}
