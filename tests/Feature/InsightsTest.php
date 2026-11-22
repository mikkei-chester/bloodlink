<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\DonationDrive;
use App\Models\DriveDonation;
use App\Models\DriveSignup;
use App\Models\Organization;
use App\Models\OrganizationStaff;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\AuditCategories;
use App\Support\Insights;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InsightsTest extends TestCase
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

    private function request(Organization $org, string $status, ?int $hoursToRelease = null): BloodRequest
    {
        $request = BloodRequest::create([
            'requester_id' => User::factory()->create()->id,
            'organization_id' => $org->id,
            'blood_type_needed' => 'O+',
            'units_needed' => 1,
            'urgency' => 'medium',
            'hospital_location' => 'Rivera Hospital',
            'city' => 'Panabo City',
            'status' => $status,
            'priority_confirmed' => $status !== 'open',
        ]);

        if ($hoursToRelease !== null) {
            $request->forceFill(['created_at' => now()->subDays(3), 'dispatched_at' => now()->subDays(3)->addHours($hoursToRelease)])->save();
        }

        return $request;
    }

    public function test_request_figures_count_only_this_organization_and_hide_rates_with_too_few_cases(): void
    {
        $org = $this->organization();
        $other = $this->organization('Other Bank');

        foreach ([1, 2, 2, 3] as $hours) {
            $this->request($org, 'fulfilled', $hours);
        }
        $this->request($org, 'expired');
        $this->request($org, 'open');
        $this->request($other, 'expired');

        $figures = (new Insights($org, 90))->requests();

        $this->assertSame(6, $figures['posted']);
        $this->assertSame(80, $figures['fulfilled_percent']); // 4 released of 5 closed
        $this->assertSame(2.0, $figures['median_hours_to_release']);
        $this->assertSame(1, $figures['waiting_for_priority']);

        // Two closed requests are too few for a percentage.
        $this->assertNull((new Insights($other, 90))->requests()['fulfilled_percent']);
    }

    public function test_requests_outside_the_period_are_left_out(): void
    {
        $org = $this->organization();
        $this->request($org, 'open')->forceFill(['created_at' => now()->subDays(100)])->save();

        $this->assertSame(0, (new Insights($org, 30))->requests()['posted']);
        $this->assertSame(0, (new Insights($org, 90))->requests()['posted']);
        $this->assertSame(1, (new Insights($org, 365))->requests()['posted']);
    }

    public function test_drive_figures_read_attendance_from_donations_and_split_reminders(): void
    {
        $org = $this->organization();
        $drive = DonationDrive::create([
            'organization_id' => $org->id, 'title' => 'Barangay drive', 'city' => 'Panabo City',
            'date' => now()->localDate()->subDays(2)->toDateString(), 'status' => 'completed', 'max_signups' => 10,
        ]);

        $members = User::factory()->count(6)->create();
        foreach ($members as $i => $member) {
            DriveSignup::create(['drive_id' => $drive->id, 'user_id' => $member->id, 'status' => 'signed_up', 'reminded_at' => $i < 4 ? now()->subDays(3) : null]);
        }
        DriveSignup::create(['drive_id' => $drive->id, 'user_id' => User::factory()->create()->id, 'status' => 'cancelled']);

        // Three of the six came, and one person came without signing up.
        foreach ($members->take(3) as $member) {
            DriveDonation::create(['drive_id' => $drive->id, 'donor_id' => $member->id, 'blood_type' => 'O+', 'units_donated' => 1, 'attended' => true]);
        }
        DriveDonation::create(['drive_id' => $drive->id, 'walk_in_name' => 'Walk In', 'blood_type' => 'A+', 'units_donated' => 1, 'attended' => true]);

        $figures = (new Insights($org, 30))->driveSignups();

        $this->assertSame(7, $figures['signups']);
        $this->assertSame(1, $figures['cancelled']);
        $this->assertSame(14, $figures['cancel_percent']);
        $this->assertSame(6, $figures['expected']);
        $this->assertSame(3, $figures['attended']);
        $this->assertSame(50, $figures['show_up_percent']);
        $this->assertSame(3, $figures['no_shows']);
        $this->assertSame(1, $figures['walk_ups']);
        $this->assertSame(4, $figures['bags']);
        $this->assertSame(60, $figures['fill_percent']); // 6 of 10 places
        $this->assertSame(4, $figures['reminded']['cases']);
        $this->assertNull($figures['reminded']['percent'], 'fewer than five cases: no percentage');
    }

    public function test_stock_figures_use_the_same_wastage_as_the_stock_page(): void
    {
        $org = $this->organization();
        StockMovement::create(['organization_id' => $org->id, 'blood_type' => 'O+', 'type' => 'INTAKE', 'change' => 10]);
        StockMovement::create(['organization_id' => $org->id, 'blood_type' => 'O+', 'type' => 'DISPATCH', 'change' => -4]);
        StockMovement::create(['organization_id' => $org->id, 'blood_type' => 'O+', 'type' => 'DISCARD', 'change' => -1]);
        StockMovement::create(['organization_id' => $org->id, 'blood_type' => 'A+', 'type' => 'ADJUST', 'change' => -1]);

        $figures = (new Insights($org, 30))->stock();

        $this->assertSame(10, $figures['intake']);
        $this->assertSame(4, $figures['dispatched']);
        $this->assertSame(1, $figures['discarded']);
        $this->assertSame(10.0, $figures['wastage_percent']);
        $this->assertSame(1, $figures['corrections']);
    }

    public function test_organization_page_shows_team_sign_ins_to_managers_but_not_to_plain_staff(): void
    {
        $org = $this->organization();
        $staff = User::factory()->create();
        OrganizationStaff::create(['organization_id' => $org->id, 'user_id' => $staff->id, 'role' => 'staff', 'added_by' => $org->user_id]);

        $this->actingAs($org->user)->get(route('organization.insights.index'))
            ->assertOk()->assertSee('Insights')->assertSee('Sign-ins')->assertViewHas('signIns');

        $this->actingAs($staff)->get(route('organization.insights.index'))
            ->assertOk()->assertViewHas('signIns', null);
    }

    public function test_insights_pages_stay_closed_to_other_accounts(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)->get(route('admin.insights.index'))->assertForbidden();
        $this->actingAs($member)->get(route('organization.insights.index'))->assertForbidden();
    }

    public function test_activity_is_grouped_by_kind_and_the_audit_page_filters_on_it(): void
    {
        $this->assertSame('requests', AuditCategories::of('Request Posted'));
        $this->assertSame('requests', AuditCategories::of('Priority Confirmed'));
        $this->assertSame('drives', AuditCategories::of('Drive Sign-up'));
        $this->assertSame('drives', AuditCategories::of('Donation Logged'));
        $this->assertSame('stock', AuditCategories::of('Stock Intake'));
        $this->assertSame('stock', AuditCategories::of('Units Expired'));
        $this->assertSame('accounts', AuditCategories::of('Staff Added'));
        $this->assertSame('other', AuditCategories::of('Something New'));

        $admin = User::factory()->create(['role' => 'admin']);
        AuditLog::create(['admin_id' => $admin->id, 'action' => 'Request Posted', 'description' => 'A request about O+']);
        AuditLog::create(['admin_id' => $admin->id, 'action' => 'Stock Intake', 'description' => 'Bags came in']);
        AuditLog::create(['admin_id' => $admin->id, 'action' => 'Something New', 'description' => 'Unlisted action']);

        $this->actingAs($admin)->get(route('admin.audit.index', ['category' => 'stock']))
            ->assertOk()->assertSee('Bags came in')->assertDontSee('A request about O+')->assertDontSee('Unlisted action');

        $this->get(route('admin.audit.index', ['category' => 'other']))
            ->assertOk()->assertSee('Unlisted action')->assertDontSee('Bags came in');

        $this->get(route('admin.audit.index', ['category' => 'nonsense']))->assertOk()->assertSee('Bags came in');
    }

    public function test_insights_pages_render_with_data(): void
    {
        $org = $this->organization();
        $this->request($org, 'fulfilled', 2);
        StockMovement::create(['organization_id' => $org->id, 'blood_type' => 'O+', 'type' => 'INTAKE', 'change' => 3]);
        AuditLog::create(['admin_id' => $org->user_id, 'action' => 'Request Posted', 'description' => 'Posted']);

        $this->actingAs($org->user)->get(route('organization.insights.index', ['days' => 365]))->assertOk()->assertSee('Blood requests')->assertSee('Stock changes');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.insights.index'))->assertOk()->assertSee('Organizations side by side')->assertSee('Test Blood Bank');
    }
}
