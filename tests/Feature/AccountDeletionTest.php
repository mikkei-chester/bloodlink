<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\BloodUnit;
use App\Models\DemandHistoryImport;
use App\Models\DonationDrive;
use App\Models\Organization;
use App\Models\OrganizationStaff;
use App\Models\StockMovement;
use App\Models\User;
use App\Notifications\RequestCancelled;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Deleting an account must not take records with it that others depend on: an organization's stock and
 * history stay, and a request nobody can receive any more is closed and its blood bank told.
 */
class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    private function bank(string $status = 'approved'): Organization
    {
        return Organization::create([
            'user_id' => User::factory()->create(['password' => 'Password123'])->id, 'org_name' => 'Abella Blood Bank',
            'org_type' => 'blood_bank', 'verification_status' => $status, 'city' => 'Panabo City',
        ]);
    }

    private function ask(Organization $org, User $requester, string $status = 'open'): BloodRequest
    {
        return BloodRequest::create([
            'requester_id' => $requester->id, 'organization_id' => $org->id, 'blood_type_needed' => 'O+', 'units_needed' => 1,
            'hospital_location' => 'Rivera Hospital', 'city' => 'Panabo City', 'status' => $status,
            'priority_confirmed' => true, 'confirmed_urgency' => 'low',
        ]);
    }

    private function member(): User
    {
        return User::factory()->create(['password' => 'Password123', 'name' => 'Mira Member', 'email' => 'mira@example.com']);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    // ---- An organization's owner ----

    public static function records(): array
    {
        return [
            'a blood bag' => ['bag'], 'stock history' => ['movement'], 'a donation drive' => ['drive'],
            'a blood request' => ['request'], 'a staff member' => ['staff'], 'imported demand totals' => ['import'],
        ];
    }

    private function give(Organization $org, string $record): void
    {
        match ($record) {
            'bag' => BloodUnit::create(['organization_id' => $org->id, 'blood_type' => 'O+', 'source' => 'walk_in',
                'expires_at' => now()->addDays(30)->toDateString(), 'status' => 'used']),
            'movement' => StockMovement::create(['organization_id' => $org->id, 'blood_type' => 'O+', 'type' => 'INTAKE',
                'change' => 1, 'reference' => 'walk in']),
            'drive' => DonationDrive::create(['organization_id' => $org->id, 'title' => 'Drive', 'location' => 'Hall',
                'city' => 'Panabo City', 'date' => now()->toDateString(), 'status' => 'completed']),
            'request' => $this->ask($org, User::factory()->create(), 'fulfilled'),
            'staff' => OrganizationStaff::create(['organization_id' => $org->id, 'user_id' => User::factory()->create()->id, 'role' => 'staff']),
            'import' => DemandHistoryImport::create(['organization_id' => $org->id, 'month' => '2026-01-01', 'blood_type' => 'O+',
                'bags' => 3, 'source' => 'Logbook']),
        };
    }

    #[DataProvider('records')]
    public function test_an_owner_cannot_delete_their_account_while_the_organization_has_records(string $record): void
    {
        $org = $this->bank();
        $this->give($org, $record);

        $this->actingAs($org->user)->delete('/profile', ['password' => 'Password123'])
            ->assertRedirect(route('profile.edit'))->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertModelExists($org);
        $this->assertModelExists($org->user);
        $this->assertAuthenticatedAs($org->user);
    }

    public function test_an_administrator_cannot_delete_that_owner_either(): void
    {
        $org = $this->bank();
        $this->give($org, 'bag');

        $this->actingAs($this->admin())->delete("/admin/users/{$org->user_id}")->assertSessionHas('error');

        $this->assertModelExists($org);
        $this->assertSame(1, BloodUnit::count());
        $this->assertSame(0, AuditLog::where('action', 'User Deleted')->count());
    }

    public function test_the_pages_explain_instead_of_offering_to_delete_that_owner(): void
    {
        $org = $this->bank();
        $this->give($org, 'drive');

        $this->actingAs($org->user)->get('/profile')->assertOk()
            ->assertSee('cannot be deleted')->assertDontSee('Delete your account permanently?');
        $this->actingAs($this->admin())->get("/admin/users/{$org->user_id}")->assertOk()
            ->assertSee('cannot be deleted')->assertSee('Suspend the organization');
    }

    public function test_an_applicant_whose_organization_has_nothing_yet_can_delete_their_account(): void
    {
        $org = $this->bank('pending');

        $this->actingAs($org->user)->get('/profile')->assertSee('Delete your account permanently?');
        $this->actingAs($org->user)->delete('/profile', ['password' => 'Password123'])->assertRedirect('/');

        $this->assertModelMissing($org);
    }

    public function test_a_staff_member_can_still_delete_their_own_account(): void
    {
        $org = $this->bank();
        $staff = $this->member();
        OrganizationStaff::create(['organization_id' => $org->id, 'user_id' => $staff->id, 'role' => 'staff']);

        $this->actingAs($staff)->delete('/profile', ['password' => 'Password123'])->assertRedirect('/');

        $this->assertModelMissing($staff);
        $this->assertModelExists($org);
    }

    // ---- A member with requests ----

    public function test_deleting_your_account_cancels_your_open_requests_and_tells_the_blood_bank(): void
    {
        $org = $this->bank();
        $member = $this->member();
        $open = $this->ask($org, $member);
        $held = $this->ask($org, $member, 'awaiting_stock');
        $released = $this->ask($org, $member, 'fulfilled');

        $this->actingAs($member)->delete('/profile', ['password' => 'Password123'])->assertRedirect('/');

        $this->assertModelMissing($member);
        $this->assertSame(['cancelled', 'cancelled', 'fulfilled'], [$open->fresh()->status, $held->fresh()->status, $released->fresh()->status]);
        $notices = $org->user->notifications()->where('type', RequestCancelled::class)->get();
        $this->assertCount(2, $notices);
        $this->assertStringContainsString('account was deleted', $notices->first()->data['title']);
        $this->assertSame(2, AuditLog::where('action', 'Request Cancelled')->count());

        $this->actingAs($org->user)->post(route('organization.requests.dispatch', $open))->assertSessionHas('error');
    }

    public function test_an_administrator_deleting_a_member_cancels_their_open_requests_too(): void
    {
        $org = $this->bank();
        $member = $this->member();
        $open = $this->ask($org, $member);

        $this->actingAs($this->admin())->delete("/admin/users/{$member->id}")->assertSessionHas('success');

        $this->assertModelMissing($member);
        $this->assertSame('cancelled', $open->fresh()->status);
        $this->assertSame(1, $org->user->notifications()->where('type', RequestCancelled::class)->count());
    }

    public function test_a_wrong_password_deletes_and_cancels_nothing(): void
    {
        $member = $this->member();
        $open = $this->ask($this->bank(), $member);

        $this->actingAs($member)->delete('/profile', ['password' => 'Wrong12345'])->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertModelExists($member);
        $this->assertSame('open', $open->fresh()->status);
    }

    public function test_deleting_your_own_account_is_recorded_without_your_name_or_email(): void
    {
        $member = $this->member();

        $this->actingAs($member)->delete('/profile', ['password' => 'Password123']);

        $entry = AuditLog::where('action', 'Account Deleted')->sole();
        $this->assertFalse($entry->by_system);
        $this->assertStringNotContainsString('Mira', $entry->description);
        $this->assertStringNotContainsString('mira@example.com', $entry->description);
    }
}
