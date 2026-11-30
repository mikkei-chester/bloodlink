<?php

namespace Tests\Feature;

use App\Models\BloodRequest;
use App\Models\DonationDrive;
use App\Models\DonorProfile;
use App\Models\Organization;
use App\Models\StockAlert;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The three dashboards say each thing once and give an empty panel one slim line (UX audit 2026-11-22).
 * What they list and link to is covered in BloodLinkWorkflowTest; this holds the layout decisions.
 */
class DashboardDeclutterTest extends TestCase
{
    use RefreshDatabase;

    private function organization(string $name = 'Test Blood Bank'): Organization
    {
        return Organization::create([
            'user_id' => User::factory()->create()->id,
            'org_name' => $name,
            'org_type' => 'blood_bank',
            'verification_status' => 'approved',
            'city' => 'Panabo City',
        ]);
    }

    private function alert(Organization $org, string $type, string $status = 'out_of_stock', int $units = 0): StockAlert
    {
        return StockAlert::create(['organization_id' => $org->id, 'blood_type' => $type, 'status' => $status, 'units_on_hand' => $units]);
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

    private function dashboardAs(Organization $org)
    {
        return $this->actingAs($org->user)->get(route('organization.dashboard'))->assertOk();
    }

    // ---------- Organization ----------

    public function test_one_or_two_short_types_each_keep_their_own_call_donors_button(): void
    {
        $org = $this->organization();
        $this->alert($org, 'B-');
        $this->alert($org, 'O-', 'critical', 1);

        $this->dashboardAs($org)
            ->assertSee('name="blood_type" value="B-"', false)
            ->assertSee('name="blood_type" value="O-"', false)
            ->assertDontSee('blood types are short');
    }

    public function test_three_or_more_short_types_become_one_row_instead_of_a_button_each(): void
    {
        $org = $this->organization();
        $this->alert($org, 'B-');
        $this->alert($org, 'O-');
        $this->alert($org, 'A-', 'critical', 1);
        $this->alert($org, 'AB+', 'low', 3);

        $html = $this->dashboardAs($org)
            ->assertSee('4 blood types are short')
            ->assertSee('Call donors for each type from the stock page.')
            ->assertSee(route('organization.stock.index'), false)
            ->getContent();

        // No per-type form (and so no repeated button), and a chip for every type.
        $this->assertStringNotContainsString('name="blood_type" value="B-"', $html);
        $this->assertSame(0, substr_count($html, 'Call donors</button>'));
        foreach (['B-', 'O-', 'A-', 'AB+'] as $type) {
            $this->assertStringContainsString('class="ob-bt" title="'.$type.':', $html);
        }
        // One line per status that has types, worst first.
        $this->assertLessThan(strpos($html, 'Critical</span>'), strpos($html, 'Out of stock</span>'));
    }

    public function test_the_organization_has_no_tiles_repeating_its_panels_only_a_line_for_the_weeks_intake(): void
    {
        $org = $this->organization();
        $this->bloodRequest($org);

        $html = $this->dashboardAs($org)
            ->assertSee('Set the priority')
            ->assertDontSee('Awaiting priority')
            ->assertSee('received in the last 7 days')
            ->assertSee(route('organization.stock.movements'), false)
            ->getContent();

        // Stock and drives have panels of their own, and the movements their own page, so none of them is repeated.
        $this->assertStringNotContainsString('class="db-strip"', $html);
        $this->assertStringNotContainsString('Latest stock movements', $html);
    }

    public function test_the_stock_bars_do_not_repeat_a_status_the_attention_band_already_lists(): void
    {
        $org = $this->organization();
        $this->alert($org, 'O-');

        $html = $this->dashboardAs($org)->assertSee('Needs your attention')->getContent();

        // O- is short and has an open alert, which the band lists, so its bar row carries no flag. A type that is
        // short with no alert yet (the check is queued) still gets its flag, so nothing short goes unmarked.
        $this->assertMatchesRegularExpression('/title="O-: 0 units"[^>]*>(?:(?!ob-bar-row).)*?<span class="ob-bar-flag"><\/span>/s', $html);
        $this->assertMatchesRegularExpression('/title="A\+: 0 units"[^>]*>(?:(?!ob-bar-row).)*?<span class="ob-bar-flag"><span class="ob-badge/s', $html);
    }

    public function test_an_organization_with_no_drives_gets_a_slim_line_and_one_with_drives_gets_the_panel(): void
    {
        $org = $this->organization();

        $this->dashboardAs($org)
            ->assertSee('No drives scheduled')
            ->assertSee(route('organization.drives.create'), false)
            ->assertDontSee('<h2 class="ob-panel-title"><i class="ph ph-megaphone" aria-hidden="true"></i> Upcoming drives</h2>', false);

        DonationDrive::create([
            'organization_id' => $org->id, 'title' => 'Barangay Drive', 'city' => 'Panabo City', 'address' => 'Covered court',
            'date' => now()->localDate()->addDays(5)->toDateString(), 'start_time' => '08:00', 'end_time' => '15:00', 'status' => 'upcoming',
        ]);

        $this->dashboardAs($org)
            ->assertSee('Barangay Drive')
            ->assertSee('<h2 class="ob-panel-title"><i class="ph ph-megaphone" aria-hidden="true"></i> Upcoming drives</h2>', false)
            ->assertDontSee('No drives scheduled');
    }

    public function test_the_request_list_puts_work_in_progress_before_older_history(): void
    {
        $org = $this->organization();
        $open = $this->bloodRequest($org);
        $open->forceFill(['created_at' => now()->subDays(10)])->saveQuietly();
        foreach (range(1, 4) as $i) {
            $this->bloodRequest($org, ['status' => 'fulfilled', 'priority_confirmed' => true, 'confirmed_urgency' => 'low'])
                ->forceFill(['created_at' => now()->subDays($i)])->saveQuietly();
        }

        // The oldest request is the only one still open, and it still makes the four shown.
        $this->dashboardAs($org)->assertViewHas('requests', fn ($requests) => $requests->count() === 4 && $requests->first()->is($open));
    }

    // ---------- Admin ----------

    public function test_an_admin_with_nothing_to_review_gets_one_line_and_the_alerts_get_the_full_width(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->alert($this->organization(), 'O+');

        // No empty queue box and no tile counting the review queue a second time. The alerts' column is
        // full width (the half-width column class is only used when there is a queue beside them).
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Nothing is waiting for review')
            ->assertDontSee('Waiting for review')
            ->assertDontSee('col-xl-6')
            ->assertSee('id="stockAlertsPanel"', false);
    }

    public function test_an_admin_with_registrations_waiting_sees_the_queue_beside_the_alerts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Organization::create([
            'user_id' => User::factory()->create()->id, 'org_name' => 'Waiting Clinic', 'org_type' => 'hospital',
            'verification_status' => 'pending', 'city' => 'Panabo City',
        ]);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('id="reviewQueue"', false)
            ->assertSee('Waiting Clinic')
            ->assertDontSee('Nothing is waiting for review');
    }

    public function test_stock_alerts_are_grouped_by_organization_and_the_no_suggestion_line_is_said_once(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $first = $this->organization('First Bank');
        $second = $this->organization('Second Bank');
        $this->alert($first, 'A+');
        $this->alert($first, 'B+');
        $this->alert($first, 'O-', 'critical', 1);
        $this->alert($second, 'AB-');

        $html = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();

        // One block per organization, each named once, with a chip per type.
        $this->assertSame(2, substr_count($html, 'class="da-alert db-group"'));
        $this->assertSame(1, substr_count($html, '>First Bank</span>'));
        $this->assertSame(1, substr_count($html, '>Second Bank</span>'));
        $this->assertStringContainsString('class="ob-bt" title="A+: 0 bags on hand"', $html);
        $this->assertStringContainsString('class="ob-bt" title="O-: 1 bag on hand"', $html);
        // The first bank's three types share one sentence instead of one each: two sentences for four alerts.
        $this->assertSame(2, substr_count($html, 'to spare right now.'));
        $this->assertMatchesRegularExpression('/No other verified facility has (A\+, B\+|B\+, A\+) or O- to spare right now\./', $html);
    }

    public function test_the_admin_stock_alerts_are_a_closed_fold_and_no_tiles_repeat_the_table(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->alert($this->organization(), 'O+');

        $html = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();

        // A fold that stays closed until opened, with the count on its bar; the alerts themselves are inside it.
        $this->assertMatchesRegularExpression('/<details class="db-fold" id="stockAlertsPanel"(?![^>]*\sopen)/', $html);
        $this->assertStringContainsString('class="da-alert db-group"', $html);
        // Accounts and units in stock were tiles the page repeated or could not act on; open requests are in the subtitle.
        $this->assertStringNotContainsString('class="db-strip"', $html);
        $this->assertStringContainsString('open request', $html);
    }

    // ---------- Member ----------

    public function test_the_member_sees_upcoming_drives_as_rows_even_without_map_coordinates_and_no_map(): void
    {
        $org = $this->organization();
        $member = User::factory()->create();
        DonationDrive::create([
            'organization_id' => $org->id, 'title' => 'Unmapped Drive', 'city' => 'Panabo City',
            'date' => now()->localDate()->addDays(4)->toDateString(), 'status' => 'upcoming',
        ]);

        $html = $this->actingAs($member)->get(route('dashboard'))->assertOk()
            ->assertSee('Unmapped Drive')
            ->assertSee('Upcoming donation drives')
            ->getContent();

        // The map (and its library) live on Find a Drive.
        $this->assertStringNotContainsString('drivesMap', $html);
        $this->assertStringNotContainsString('leaflet', $html);
        $this->assertStringContainsString('href="'.route('ui.donationDriveDetails', DonationDrive::first()).'" class="md-drive', $html);
    }

    public function test_a_new_member_sees_no_tiles_of_zeros_and_only_one_crimson_button(): void
    {
        $member = User::factory()->create();

        $html = $this->actingAs($member)->get(route('dashboard'))->assertOk()
            ->assertSee('Become a donor')
            ->assertDontSee('Your open requests')
            ->assertDontSee('Donor level')
            ->assertSee('No drives scheduled right now')
            ->getContent();

        $this->assertStringNotContainsString('class="db-strip"', $html);
        // "Request blood" is a plain button here; the donor card step owns the crimson one.
        $this->assertStringContainsString('href="'.route('ui.request-donation').'" class="ob-btn "', $html);
    }

    public function test_a_member_waiting_on_a_request_keeps_request_blood_as_the_primary_action(): void
    {
        $request = $this->bloodRequest($this->organization());

        $html = $this->actingAs($request->requester)->get(route('dashboard'))->assertOk()
            ->assertSee('id="activeRequest"', false)
            ->assertSee('Your open requests')
            ->getContent();

        $this->assertStringContainsString('href="'.route('ui.request-donation').'" class="ob-btn ob-btn-primary"', $html);
    }

    public function test_a_card_with_a_last_donation_date_but_no_recorded_donation_does_not_claim_a_first_donation(): void
    {
        $member = User::factory()->create();
        DonorProfile::create([
            'user_id' => $member->id, 'blood_type' => 'O+', 'verification_status' => 'approved', 'is_available' => true,
            'last_donation_date' => now()->localDate()->subMonths(8)->toDateString(),
        ]);

        $this->actingAs($member)->get(route('dashboard'))->assertOk()
            ->assertSee('None recorded on BloodLink yet')
            ->assertDontSee('Your first donation will show here');
    }

    public function test_the_organization_dashboard_carries_a_bag_row_for_phones_that_says_the_state_in_words(): void
    {
        $org = $this->organization();
        $this->alert($org, 'O-');

        $this->dashboardAs($org)
            ->assertSee('<ul class="bag-row">', false)
            // The state is in the label and the words under the bag, never colour alone.
            // Read out from hidden text inside the list item (a role on the li would break the list).
            ->assertSee('<span class="visually-hidden">O-: 0 bags, out of stock</span>', false)
            ->assertSee('<span class="bag-state" aria-hidden="true">Out</span>', false);
    }

    public function test_every_signed_in_portal_loads_the_self_hosted_app_font(): void
    {
        $org = $this->organization();
        $member = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        foreach ([[$org->user, 'organization.dashboard'], [$member, 'dashboard'], [$admin, 'admin.dashboard']] as [$user, $route]) {
            $html = $this->actingAs($user)->get(route($route))->assertOk()
                ->assertSee('vendor/fonts/fonts.css', false)
                ->getContent();
            // Self-hosted only: no font host is reached.
            $this->assertStringNotContainsString('fonts.googleapis.com', $html);
        }
    }

    public function test_a_member_who_can_donate_gets_the_drive_named_once_not_highlighted_twice(): void
    {
        $member = User::factory()->create();
        DonorProfile::create([
            'user_id' => $member->id, 'blood_type' => 'O+', 'verification_status' => 'approved', 'is_available' => true,
            'last_donation_date' => now()->localDate()->subMonths(8)->toDateString(),
        ]);
        DonationDrive::create([
            'organization_id' => $this->organization()->id, 'title' => 'Barangay Drive', 'city' => 'Panabo City',
            'date' => now()->localDate()->addDays(3)->toDateString(), 'status' => 'upcoming',
        ]);

        $html = $this->actingAs($member)->get(route('dashboard'))->assertOk()
            ->assertSee('You can donate now')
            ->assertSee('Barangay Drive')
            ->getContent();

        // The lead card already names the drive and links to it, so the list row below it is not tinted as well.
        $this->assertStringContainsString('class="db-next is-lead"', $html);
        $this->assertStringNotContainsString('md-drive is-lead', $html);
    }
}
