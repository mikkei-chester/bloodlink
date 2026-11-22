<?php

namespace Tests\Feature;

use App\Models\BloodRequest;
use App\Models\BloodUnit;
use App\Models\DonationDrive;
use App\Models\DriveDonation;
use App\Models\DriveSignup;
use App\Models\Organization;
use App\Models\Response;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The administrator's read-only pages for blood requests and donation drives (2026-11-22). They only
 * look: nothing on them changes a request or a drive, and they never name donors.
 */
class AdminRequestsDrivesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function organization(string $name = 'Clinic One'): Organization
    {
        return Organization::create([
            'user_id' => User::factory()->create()->id,
            'org_name' => $name,
            'org_type' => 'blood_bank',
            'verification_status' => 'approved',
            'city' => 'Panabo City',
        ]);
    }

    private function bloodRequest(Organization $org, array $attributes = [], string $requesterName = 'Rita Requester'): BloodRequest
    {
        return BloodRequest::create($attributes + [
            'requester_id' => User::factory()->create(['name' => $requesterName])->id,
            'organization_id' => $org->id,
            'blood_type_needed' => 'O+',
            'units_needed' => 2,
            'hospital_location' => 'Rivera Hospital',
            'city' => 'Panabo City',
            'notes' => 'Patient is in ward 4, bed 12.',
            'status' => 'open',
            'priority_confirmed' => false,
        ]);
    }

    private function drive(Organization $org, array $attributes = []): DonationDrive
    {
        return DonationDrive::create($attributes + [
            'organization_id' => $org->id,
            'title' => 'Plaza Drive',
            'city' => 'Panabo City',
            'date' => now()->localDate()->toDateString(),
            'status' => 'upcoming',
        ]);
    }

    // ---- requests ----

    public function test_the_request_list_shows_every_organizations_requests_but_never_names_the_requester(): void
    {
        $a = $this->organization('Clinic One');
        $b = $this->organization('Clinic Two');
        $first = $this->bloodRequest($a, [], 'Rita Requester');
        $second = $this->bloodRequest($b, ['blood_type_needed' => 'AB-', 'status' => 'fulfilled'], 'Sam Seeker');

        $this->actingAs($this->admin())->get(route('admin.requests.index'))
            ->assertOk()
            ->assertSee("#{$first->id}")
            ->assertSee("#{$second->id}")
            ->assertSee('Clinic One')
            ->assertSee('Clinic Two')
            ->assertSee('Rivera Hospital')
            ->assertDontSee('Rita Requester')
            ->assertDontSee('Sam Seeker')
            ->assertDontSee('Patient is in ward 4');
    }

    public function test_the_request_list_filters_by_status_blood_type_organization_and_search(): void
    {
        $a = $this->organization('Clinic One');
        $b = $this->organization('Clinic Two');
        $open = $this->bloodRequest($a, ['hospital_location' => 'Alpha Hospital']);
        $fulfilled = $this->bloodRequest($a, ['status' => 'fulfilled', 'blood_type_needed' => 'B+', 'hospital_location' => 'Bravo Hospital']);
        $other = $this->bloodRequest($b, ['hospital_location' => 'Charlie Hospital', 'city' => 'Davao City']);
        $admin = $this->admin();

        // Each filter keeps what matches and drops what does not.
        $this->actingAs($admin)->get(route('admin.requests.index', ['status' => 'fulfilled']))
            ->assertSee('Bravo Hospital')->assertDontSee('Alpha Hospital')->assertDontSee('Charlie Hospital');
        $this->actingAs($admin)->get(route('admin.requests.index', ['type' => 'B+']))
            ->assertSee('Bravo Hospital')->assertDontSee('Alpha Hospital');
        $this->actingAs($admin)->get(route('admin.requests.index', ['organization' => $b->id]))
            ->assertSee('Charlie Hospital')->assertDontSee('Alpha Hospital');
        $this->actingAs($admin)->get(route('admin.requests.index', ['q' => 'Davao']))
            ->assertSee('Charlie Hospital')->assertDontSee('Alpha Hospital');
        $this->actingAs($admin)->get(route('admin.requests.index', ['q' => '#'.$open->id]))
            ->assertSee('Alpha Hospital')->assertDontSee('Bravo Hospital')->assertDontSee('Charlie Hospital');

        // Rubbish in the address is ignored, not an error.
        $this->actingAs($admin)->get('/admin/requests?status[]=x&type=ZZ&organization=abc')->assertOk();
    }

    public function test_the_status_tabs_count_what_the_other_filters_leave(): void
    {
        $a = $this->organization('Clinic One');
        $b = $this->organization('Clinic Two');
        $this->bloodRequest($a);
        $this->bloodRequest($a, ['status' => 'fulfilled']);
        $this->bloodRequest($b);

        $response = $this->actingAs($this->admin())->get(route('admin.requests.index', ['organization' => $a->id]))->assertOk();

        $this->assertSame(2, $response->viewData('counts')->sum());
        $this->assertSame(1, (int) $response->viewData('counts')['fulfilled']);
        $this->assertSame(2, $response->viewData('requests')->total());
    }

    public function test_the_request_page_shows_the_facts_and_the_requester_account_but_not_the_notes(): void
    {
        $org = $this->organization('Clinic One');
        $req = $this->bloodRequest($org, ['status' => 'fulfilled', 'priority_confirmed' => true, 'confirmed_urgency' => 'critical', 'dispatched_at' => now()], 'Rita Requester');
        BloodUnit::create(['organization_id' => $org->id, 'blood_type' => 'O+', 'source' => 'walk_in', 'expires_at' => now()->addDays(20)->toDateString(), 'status' => 'used', 'dispatched_request_id' => $req->id]);
        Response::create(['blood_request_id' => $req->id, 'donor_id' => User::factory()->create(['name' => 'Dora Donor'])->id, 'status' => 'interested']);

        $this->actingAs($this->admin())->get(route('admin.requests.show', $req))
            ->assertOk()
            ->assertSee("Request #{$req->id}")
            ->assertSee('Fulfilled')
            ->assertSee('Rivera Hospital')
            ->assertSee('Critical')
            ->assertSee('Clinic One')
            ->assertSee(BloodUnit::where('dispatched_request_id', $req->id)->value('unit_number'))
            ->assertSee('Rita Requester')                         // so an administrator can follow up
            ->assertSee(route('admin.users.show', $req->requester_id), false)
            ->assertDontSee('Dora Donor')                          // donors who answered are counted, never named
            ->assertDontSee('Patient is in ward 4')                // notes stay with the blood bank
            ->assertSee('Offered to help');
    }

    public function test_a_request_whose_requester_or_organization_is_gone_still_opens(): void
    {
        $org = $this->organization();
        $req = $this->bloodRequest($org);
        $req->requester->delete();
        $org->delete();

        $this->actingAs($this->admin())->get(route('admin.requests.show', $req->fresh()))
            ->assertOk()
            ->assertSee('account was deleted')
            ->assertSee('no longer exists');
        $this->actingAs($this->admin())->get(route('admin.requests.index'))->assertOk()->assertSee('Deleted organization');
    }

    // ---- drives ----

    public function test_the_drive_list_shows_counts_and_filters(): void
    {
        $a = $this->organization('Clinic One');
        $b = $this->organization('Clinic Two');
        $done = $this->drive($a, ['title' => 'Alpha Drive', 'status' => 'completed', 'date' => now()->localDate()->subDays(5)->toDateString(), 'max_signups' => 10]);
        $this->drive($b, ['title' => 'Bravo Drive', 'city' => 'Davao City']);

        $member = User::factory()->create(['name' => 'Mia Member']);
        DriveSignup::create(['drive_id' => $done->id, 'user_id' => $member->id, 'status' => 'signed_up']);
        DriveDonation::create(['drive_id' => $done->id, 'donor_id' => $member->id, 'blood_type' => 'O+', 'units_donated' => 1, 'attended' => true]);

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.drives.index'))
            ->assertOk()
            ->assertSee('Alpha Drive')->assertSee('Bravo Drive')
            ->assertSee('Clinic One')->assertSee('Clinic Two')
            ->assertSee('of 10')                      // sign-ups against the limit
            ->assertDontSee('Mia Member');            // counts only

        $this->actingAs($admin)->get(route('admin.drives.index', ['status' => 'completed']))
            ->assertSee('Alpha Drive')->assertDontSee('Bravo Drive');
        $this->actingAs($admin)->get(route('admin.drives.index', ['organization' => $b->id]))
            ->assertSee('Bravo Drive')->assertDontSee('Alpha Drive');
        $this->actingAs($admin)->get(route('admin.drives.index', ['q' => 'Davao']))
            ->assertSee('Bravo Drive')->assertDontSee('Alpha Drive');

        $row = $this->actingAs($admin)->get(route('admin.drives.index'))->viewData('drives')->firstWhere('id', $done->id);
        $this->assertSame(1, $row->signups_count);
        $this->assertSame(1, $row->attended_count);
        $this->assertSame(1, (int) $row->bags_sum);
    }

    public function test_the_drive_page_counts_attendance_without_naming_anyone(): void
    {
        $org = $this->organization('Clinic One');
        $drive = $this->drive($org, ['title' => 'Plaza Drive', 'status' => 'completed', 'date' => now()->localDate()->subDay()->toDateString()]);

        $gave = User::factory()->create(['name' => 'Gina Giver']);
        $noShow = User::factory()->create(['name' => 'Nico NoShow']);
        $cancelled = User::factory()->create(['name' => 'Cara Cancelled']);
        DriveSignup::create(['drive_id' => $drive->id, 'user_id' => $gave->id, 'status' => 'signed_up']);
        DriveSignup::create(['drive_id' => $drive->id, 'user_id' => $noShow->id, 'status' => 'signed_up']);
        DriveSignup::create(['drive_id' => $drive->id, 'user_id' => $cancelled->id, 'status' => 'cancelled']);
        DriveDonation::create(['drive_id' => $drive->id, 'donor_id' => $gave->id, 'blood_type' => 'O+', 'units_donated' => 1, 'attended' => true]);
        DriveDonation::create(['drive_id' => $drive->id, 'donor_id' => null, 'walk_in_name' => 'Walt Walkin', 'blood_type' => 'A+', 'units_donated' => 1, 'attended' => true]);

        $response = $this->actingAs($this->admin())->get(route('admin.drives.show', $drive))
            ->assertOk()
            ->assertSee('Plaza Drive')
            ->assertSee('Clinic One')
            ->assertDontSee('Gina Giver')->assertDontSee('Nico NoShow')->assertDontSee('Cara Cancelled')->assertDontSee('Walt Walkin');

        $this->assertSame([
            'signedUp' => 2, 'cancelledSignups' => 1, 'attended' => 2, 'walkIns' => 1, 'bags' => 2, 'noShows' => 1,
        ], $response->viewData('stats'));
        $this->assertSame(['A+' => 1, 'O+' => 1], $response->viewData('byType')->sortKeys()->map(fn ($n) => (int) $n)->all());
    }

    // ---- access and wiring ----

    public function test_only_administrators_open_these_pages(): void
    {
        $org = $this->organization();
        $req = $this->bloodRequest($org);
        $drive = $this->drive($org);
        $member = User::factory()->create();

        foreach ([route('admin.requests.index'), route('admin.requests.show', $req), route('admin.drives.index'), route('admin.drives.show', $drive)] as $url) {
            $this->actingAs($member)->get($url)->assertNotFound();
            $this->actingAs($org->user)->get($url)->assertNotFound();
        }

        $this->post(route('logout'));
        $this->get(route('admin.requests.index'))->assertRedirect('/login');
        $this->get(route('admin.drives.index'))->assertRedirect('/login');
    }

    public function test_the_pages_change_nothing_and_have_no_write_routes(): void
    {
        $org = $this->organization();
        $req = $this->bloodRequest($org);
        $drive = $this->drive($org);
        $before = [$req->fresh()->toArray(), $drive->fresh()->toArray()];

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.requests.show', $req))->assertOk();
        $this->actingAs($admin)->get(route('admin.drives.show', $drive))->assertOk();
        $this->assertSame($before, [$req->fresh()->toArray(), $drive->fresh()->toArray()]);

        // Only GET and HEAD exist for them.
        foreach (['admin/requests', "admin/requests/{$req->id}", 'admin/drives', "admin/drives/{$drive->id}"] as $path) {
            $this->actingAs($admin)->post("/{$path}")->assertStatus(405);
            $this->actingAs($admin)->delete("/{$path}")->assertStatus(405);
        }
    }

    public function test_the_sidebar_links_to_both_pages(): void
    {
        $this->actingAs($this->admin())->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.requests.index'), false)
            ->assertSee(route('admin.drives.index'), false);
    }
}
