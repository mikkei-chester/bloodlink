<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\DonorProfile;
use App\Models\LoginEvent;
use App\Models\Organization;
use App\Models\OrganizationStaff;
use App\Models\User;
use App\Notifications\AccountAccessChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * An administrator can suspend an approved organization or a member, and reinstate them (2026-11-22).
 * Suspending is the reversible step: nothing is deleted.
 */
class SuspensionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function organization(string $status = 'approved', string $name = 'Clinic One'): Organization
    {
        return Organization::create([
            'user_id' => User::factory()->create()->id,
            'org_name' => $name,
            'org_type' => 'blood_bank',
            'verification_status' => $status,
            'city' => 'Panabo City',
            // Request Blood lists only organizations that are pinned on the map.
            'latitude' => 7.3086,
            'longitude' => 125.6841,
        ]);
    }

    private function staffOf(Organization $org): User
    {
        $user = User::factory()->create();
        OrganizationStaff::create(['organization_id' => $org->id, 'user_id' => $user->id, 'role' => 'staff', 'added_by' => $org->user_id]);

        return $user;
    }

    // ---- organizations ----

    public function test_suspending_an_organization_closes_its_portal_for_the_whole_team_and_tells_them(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $org = $this->organization();
        $staff = $this->staffOf($org);

        $this->actingAs($admin)
            ->post(route('admin.organizations.suspend', $org), ['reason' => 'Bags were released without the priority check.'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $org->refresh();
        $this->assertSame('suspended', $org->verification_status);
        $this->assertSame('Bags were released without the priority check.', $org->suspension_reason);
        $this->assertSame($admin->id, $org->suspended_by);
        $this->assertNotNull($org->suspended_at);
        $this->assertTrue(AuditLog::where('action', 'Organization Suspended')->exists());

        // The owner and the staff member are both told.
        Notification::assertSentTo($org->user, AccountAccessChanged::class);
        Notification::assertSentTo($staff, AccountAccessChanged::class);

        // Both are met by the notice, not the portal; nothing can be changed.
        foreach ([$org->user, $staff] as $person) {
            $this->actingAs($person)->get(route('organization.dashboard'))->assertRedirect(route('organizations.show', $org));
            $this->actingAs($person)->post('/organization/drives', [])->assertForbidden();
            $this->actingAs($person)->get(route('organizations.show', $org))
                ->assertOk()
                ->assertSee('Your organization is suspended')
                ->assertSee('Bags were released without the priority check.')
                ->assertSee('Closed while suspended');
        }
    }

    public function test_a_suspended_organization_drops_out_of_what_members_can_pick(): void
    {
        $open = $this->organization('approved', 'Open Blood Bank');
        $suspended = $this->organization('approved', 'Suspended Blood Bank');

        $this->actingAs($this->admin())->post(route('admin.organizations.suspend', $suspended), ['reason' => 'Under investigation.'])
            ->assertSessionHas('success');
        $this->assertSame('suspended', $suspended->fresh()->verification_status);
        $this->assertSame('approved', $open->fresh()->verification_status);

        $member = User::factory()->create();
        // Read the list the page is given, not its text: the admin's "... was suspended" flash message is
        // still in this test's session and would put the name on the page.
        $listed = $this->actingAs($member)->get(route('ui.request-donation'))
            ->assertOk()
            ->viewData('organizations')->pluck('name')->all();
        $this->assertContains('Open Blood Bank', $listed);
        $this->assertNotContains('Suspended Blood Bank', $listed);

        $this->actingAs($member)->post(route('requests.store'), ['organization_id' => $suspended->id])
            ->assertSessionHasErrors('organization_id');
    }

    public function test_only_an_approved_organization_can_be_suspended_and_a_reason_is_required(): void
    {
        $admin = $this->admin();
        $pending = $this->organization('pending');
        $approved = $this->organization('approved', 'Clinic Two');

        $this->actingAs($admin)->post(route('admin.organizations.suspend', $pending), ['reason' => 'Because I said so.'])
            ->assertSessionHas('error');
        $this->assertSame('pending', $pending->fresh()->verification_status);

        $this->actingAs($admin)->post(route('admin.organizations.suspend', $approved), ['reason' => ''])
            ->assertSessionHasErrors('reason');
        $this->actingAs($admin)->post(route('admin.organizations.suspend', $approved), ['reason' => 'no'])
            ->assertSessionHasErrors('reason');
        $this->assertSame('approved', $approved->fresh()->verification_status);
    }

    public function test_approve_and_reject_do_not_quietly_undo_a_suspension(): void
    {
        $admin = $this->admin();
        $org = $this->organization();
        $this->actingAs($admin)->post(route('admin.organizations.suspend', $org), ['reason' => 'Under investigation.']);

        $this->actingAs($admin)->post(route('admin.organizations.approve', $org))->assertSessionHas('error');
        $this->actingAs($admin)->post(route('admin.organizations.reject', $org), ['note' => 'x'])->assertSessionHas('error');

        $this->assertSame('suspended', $org->fresh()->verification_status);
    }

    public function test_reinstating_returns_the_organization_to_approved_with_everything_in_place(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $org = $this->organization();

        $this->actingAs($admin)->post(route('admin.organizations.suspend', $org), ['reason' => 'Under investigation.']);
        $this->actingAs($admin)->post(route('admin.organizations.reinstate', $org))->assertSessionHas('success');

        $org->refresh();
        $this->assertSame('approved', $org->verification_status);
        $this->assertNull($org->suspended_at);
        $this->assertNull($org->suspension_reason);
        $this->assertNull($org->suspended_by);
        $this->assertTrue(AuditLog::where('action', 'Organization Reinstated')->exists());
        Notification::assertSentToTimes($org->user, AccountAccessChanged::class, 2);   // suspended, then reinstated

        $this->actingAs($org->user)->get(route('organization.dashboard'))->assertOk();

        // Reinstating something that is not suspended changes nothing.
        $this->actingAs($admin)->post(route('admin.organizations.reinstate', $org))->assertSessionHas('error');
    }

    public function test_the_admin_organization_page_offers_suspend_and_reinstate(): void
    {
        $admin = $this->admin();
        $org = $this->organization();

        $this->actingAs($admin)->get(route('admin.organizations.index'))
            ->assertOk()
            ->assertSee(route('admin.organizations.suspend', $org), false);

        $this->actingAs($admin)->post(route('admin.organizations.suspend', $org), ['reason' => 'Under investigation.']);

        $this->actingAs($admin)->get(route('admin.organizations.index', ['status' => 'suspended']))
            ->assertOk()
            ->assertSee(route('admin.organizations.reinstate', $org), false)
            ->assertSee('Under investigation.');
    }

    // ---- members ----

    public function test_suspending_a_member_signs_them_out_and_blocks_sign_in_until_reinstated(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $member = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.suspend', $member), ['reason' => 'Posted false blood requests.'])
            ->assertSessionHas('success');

        $member->refresh();
        $this->assertTrue($member->isSuspended());
        $this->assertSame($admin->id, $member->suspended_by);
        $this->assertTrue(AuditLog::where('action', 'Account Suspended')->exists());
        Notification::assertSentTo($member, AccountAccessChanged::class);

        // Signing in is refused with the reason, and the attempt is recorded.
        $this->post('/logout');
        $this->post(route('login'), ['email' => $member->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame(1, LoginEvent::where('user_id', $member->id)->where('result', LoginEvent::SUSPENDED)->count());
        $this->assertStringContainsString(
            'Posted false blood requests.',
            session('errors')->first('email')
        );

        // Reinstated: they can sign in again.
        $this->actingAs($admin)->post(route('admin.users.reinstate', $member))->assertSessionHas('success');
        $this->assertFalse($member->fresh()->isSuspended());
        $this->post('/logout');
        $this->post(route('login'), ['email' => $member->email, 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticatedAs($member);
    }

    public function test_a_member_who_is_signed_in_when_suspended_is_signed_out_on_their_next_request(): void
    {
        $admin = $this->admin();
        $member = User::factory()->create();

        $this->actingAs($member)->get(route('dashboard'))->assertOk();

        // Suspended while their session is still open (here the session is not deleted, to prove the net).
        $member->forceFill(['suspended_at' => now(), 'suspension_reason' => 'Test reason.'])->save();

        $this->actingAs($member)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_administrators_organizations_and_yourself_are_not_suspended_from_the_users_page(): void
    {
        $admin = $this->admin();
        $otherAdmin = $this->admin();
        $org = $this->organization();

        foreach ([$admin, $otherAdmin, $org->user] as $target) {
            $this->actingAs($admin)->post(route('admin.users.suspend', $target), ['reason' => 'Not allowed here.'])
                ->assertSessionHas('error');
            $this->assertFalse($target->fresh()->isSuspended());
        }
    }

    public function test_a_suspended_member_is_left_out_of_donor_search_and_reminders(): void
    {
        Notification::fake();
        $org = $this->organization();
        $found = User::factory()->create(['name' => 'Findable Donor']);
        $hidden = User::factory()->create(['name' => 'Findable Suspended']);
        foreach ([$found, $hidden] as $user) {
            DonorProfile::create([
                'user_id' => $user->id, 'blood_type' => 'O+', 'verification_status' => 'approved',
                'is_available' => true, 'last_donation_date' => now()->subYear()->toDateString(),
            ]);
        }
        $this->actingAs($this->admin())->post(route('admin.users.suspend', $hidden), ['reason' => 'Under review.']);

        $this->actingAs($org->user)->getJson(route('organization.donors.search', ['q' => 'Findable']))
            ->assertOk()
            ->assertJsonFragment(['name' => 'Findable Donor'])
            ->assertJsonMissing(['name' => 'Findable Suspended']);

        // The "you can donate again" reminder skips them, and is not marked, so it can still come later.
        $this->artisan('bloodlink:eligibility-reminders')->assertExitCode(0);
        $this->assertNotNull($found->donorProfile->fresh()->eligibility_reminded_at);
        $this->assertNull($hidden->donorProfile->fresh()->eligibility_reminded_at);
    }

    // ---- access ----

    public function test_only_administrators_can_use_the_suspend_and_reinstate_routes(): void
    {
        $org = $this->organization();
        $member = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($member)->post(route('admin.organizations.suspend', $org), ['reason' => 'Not an admin.'])->assertNotFound();
        $this->actingAs($member)->post(route('admin.organizations.reinstate', $org))->assertNotFound();
        $this->actingAs($member)->post(route('admin.users.suspend', $other), ['reason' => 'Not an admin.'])->assertNotFound();
        $this->actingAs($org->user)->post(route('admin.users.reinstate', $other))->assertNotFound();

        $this->assertSame('approved', $org->fresh()->verification_status);
        $this->assertFalse($other->fresh()->isSuspended());
    }

    public function test_suspension_fields_cannot_be_set_through_a_profile_form(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)->patch(route('profile.update'), [
            'name' => $member->name,
            'email' => $member->email,
            'suspended_at' => now()->toDateTimeString(),
            'suspension_reason' => 'x',
        ]);

        $this->assertFalse($member->fresh()->isSuspended());
    }
}
