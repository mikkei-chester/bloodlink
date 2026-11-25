<?php

namespace Tests\Feature;

use App\Models\BloodStock;
use App\Models\BloodUnit;
use App\Models\DonorProfile;
use App\Models\Organization;
use App\Models\OrganizationStaff;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\DataChecks;
use App\Support\SystemHealth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The admin dashboard's System health card also says whether the records agree with themselves
 * (App\Support\DataChecks). Read-only, and never worse than "worth a look".
 */
class DataChecksTest extends TestCase
{
    use RefreshDatabase;

    private function statuses(): array
    {
        return collect(SystemHealth::checks())->pluck('status', 'key')->all();
    }

    private function detail(string $key): string
    {
        return collect(SystemHealth::checks())->firstWhere('key', $key)['detail'];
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

    private function bag(Organization $org, string $type, string $expires): BloodUnit
    {
        return BloodUnit::create(['organization_id' => $org->id, 'blood_type' => $type, 'source' => 'walk_in', 'expires_at' => $expires, 'status' => 'available']);
    }

    public function test_a_clean_platform_has_every_data_check_ok(): void
    {
        $org = $this->organization();
        $this->artisan('bloodlink:reconcile-stock')->assertSuccessful();   // no bags, no counters

        $this->assertSame(['data_stock' => 'ok', 'data_expired' => 'ok', 'data_accounts' => 'ok'], array_intersect_key($this->statuses(), array_flip(['data_stock', 'data_expired', 'data_accounts'])));
        $this->assertSame([], DataChecks::stockMismatches());
        $this->assertSame([], DataChecks::accountTypeViolations());
    }

    public function test_a_stock_counter_that_drifted_from_the_bags_is_named_and_clears_when_fixed(): void
    {
        $org = $this->organization('Clinic One');
        // Two A+ bags with no counter row at all: the counter (0) and the bags (2) disagree.
        $this->bag($org, 'A+', now()->addDays(20)->toDateString());
        $this->bag($org, 'A+', now()->addDays(20)->toDateString());

        $this->assertSame('warn', $this->statuses()['data_stock']);
        $this->assertStringContainsString('Clinic One A+: counter 0, bags 2', $this->detail('data_stock'));

        // It only reports; the existing reconcile command is what fixes it.
        $this->assertSame('warn', $this->statuses()['data_stock']);
        $this->artisan('bloodlink:reconcile-stock', ['--fix' => true])->assertSuccessful();
        $this->assertSame('ok', $this->statuses()['data_stock']);
    }

    public function test_a_bag_that_expired_more_than_a_day_ago_but_is_still_counted_is_reported(): void
    {
        $org = $this->organization();

        // Expired yesterday: the hourly job has until the next hour, so this is not a finding yet.
        $this->bag($org, 'O+', now()->localDate()->subDay()->toDateString());
        $this->assertSame(0, DataChecks::expiredStillCounted());

        $this->bag($org, 'O+', now()->localDate()->subDays(3)->toDateString());
        $this->assertSame(1, DataChecks::expiredStillCounted());
        $this->assertSame('warn', $this->statuses()['data_expired']);
        $this->assertStringContainsString('1 bag is still counted', $this->detail('data_expired'));
    }

    public function test_accounts_that_break_the_three_account_types_are_found(): void
    {
        $org = $this->organization();

        // An administrator that also holds a donor card.
        $admin = User::factory()->create(['role' => 'admin']);
        DonorProfile::create(['user_id' => $admin->id, 'blood_type' => 'O+', 'verification_status' => 'approved', 'is_available' => true]);

        // An organization's owner that also holds a donor card.
        DonorProfile::create(['user_id' => $org->user_id, 'blood_type' => 'A+', 'verification_status' => 'approved', 'is_available' => true]);

        // A member who is fine: a donor card and nothing else.
        $member = User::factory()->create();
        DonorProfile::create(['user_id' => $member->id, 'blood_type' => 'B+', 'verification_status' => 'approved', 'is_available' => true]);

        // Staff of the organization, fine.
        $staff = User::factory()->create();
        OrganizationStaff::create(['organization_id' => $org->id, 'user_id' => $staff->id, 'role' => 'staff', 'added_by' => $org->user_id]);

        $expected = [$admin->id, $org->user_id];
        sort($expected);   // reported oldest account first
        $this->assertSame($expected, DataChecks::accountTypeViolations());
        $this->assertSame('warn', $this->statuses()['data_accounts']);
        $this->assertStringContainsString('2 accounts break the rule', $this->detail('data_accounts'));
        $this->assertStringContainsString("#{$admin->id}", $this->detail('data_accounts'));
    }

    public function test_the_dashboard_lists_the_data_checks_and_a_finding_is_not_an_emergency(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $org = $this->organization('Clinic One');
        $this->bag($org, 'AB-', now()->addDays(10)->toDateString());   // a counter that does not match

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('Stock counters match the bags')
            ->assertSee('Expired bags taken out of stock')
            ->assertSee('Every account is one type')
            ->assertSee('Clinic One AB-: counter 0, bags 1')
            ->assertSee('Worth a look')
            ->assertDontSee('id="healthBanner"', false);   // the red banner is for stopped background work only
    }

    public function test_the_checks_never_change_any_data(): void
    {
        $org = $this->organization();
        $this->bag($org, 'A+', now()->subDays(5)->toDateString());
        $before = [BloodUnit::count(), BloodStock::count(), User::count(), StockMovement::count()];

        SystemHealth::checks();

        $this->assertSame($before, [BloodUnit::count(), BloodStock::count(), User::count(), StockMovement::count()]);
        $this->assertSame('available', BloodUnit::first()->status);
    }
}
