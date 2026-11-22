<?php

namespace Tests\Feature;

use App\Models\LoginEvent;
use App\Models\Organization;
use App\Models\OrganizationStaff;
use App\Models\User;
use App\Support\LoginHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SignInHistoryTest extends TestCase
{
    use RefreshDatabase;

    private const CHROME_WINDOWS = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36';

    private const SAFARI_IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';

    private function organization(): Organization
    {
        return Organization::create([
            'user_id' => User::factory()->create()->id,
            'org_name' => 'Test Blood Bank',
            'org_type' => 'blood_bank',
            'verification_status' => 'approved',
            'city' => 'Panabo City',
        ]);
    }

    private function staffMember(Organization $org, string $role = 'staff'): User
    {
        $user = User::factory()->create();
        OrganizationStaff::create(['organization_id' => $org->id, 'user_id' => $user->id, 'role' => $role, 'added_by' => $org->user_id]);

        return $user;
    }

    private function signIn(string $email, string $password = 'password', array $extra = [], string $agent = self::CHROME_WINDOWS)
    {
        return $this->withHeader('User-Agent', $agent)->post(route('login'), ['email' => $email, 'password' => $password] + $extra);
    }

    public function test_a_successful_sign_in_is_recorded_without_the_password(): void
    {
        $user = User::factory()->create();

        $this->signIn($user->email)->assertRedirect();

        $event = LoginEvent::firstOrFail();
        $this->assertSame($user->id, $event->user_id);
        $this->assertSame('success', $event->result);
        $this->assertSame('donor', $event->portal);
        $this->assertSame('Chrome on Windows', $event->device);
        $this->assertNotNull($event->ip);
        $this->assertNull($event->email_attempted, 'a known account is linked by id, not by repeating its email');
        $this->assertStringNotContainsString('password', json_encode($event->getAttributes()));
    }

    public function test_a_wrong_password_and_an_unknown_email_are_recorded_differently(): void
    {
        $user = User::factory()->create();

        $this->signIn($user->email, 'Wrong-Password1');
        $this->signIn('nobody@example.test', 'Wrong-Password1');

        $failed = LoginEvent::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('failed', $failed->result);

        $unknown = LoginEvent::whereNull('user_id')->firstOrFail();
        $this->assertSame('failed', $unknown->result);
        $this->assertSame('nobody@example.test', $unknown->email_attempted);
        $this->assertGuest();
    }

    public function test_signing_in_on_the_wrong_tab_is_noted(): void
    {
        $user = User::factory()->create();

        $this->signIn($user->email, 'password', ['portal' => 'admin']);

        $event = LoginEvent::firstOrFail();
        $this->assertSame('admin', $event->tab);
        $this->assertSame('donor', $event->portal);
        $this->assertTrue($event->wrongTab());
    }

    public function test_a_new_device_is_flagged_only_after_the_first_sign_in(): void
    {
        $user = User::factory()->create();

        $this->signIn($user->email);
        $this->post(route('logout'));
        $this->signIn($user->email, 'password', [], self::SAFARI_IPHONE);
        $this->post(route('logout'));
        $this->signIn($user->email, 'password', [], self::SAFARI_IPHONE);

        $flags = LoginEvent::orderBy('id')->pluck('new_device')->map(fn ($v) => (bool) $v)->all();
        $this->assertSame([false, true, false], $flags);
    }

    public function test_too_many_failures_are_recorded_as_a_lockout(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 6) as $i) {
            $this->signIn($user->email, 'Wrong-Password1');
        }

        $this->assertSame(5, LoginEvent::where('user_id', $user->id)->where('result', 'failed')->count());
        $this->assertSame(1, LoginEvent::where('user_id', $user->id)->where('result', 'locked')->count());
    }

    public function test_removed_staff_are_recorded_and_still_refused(): void
    {
        $org = $this->organization();
        $staff = $this->staffMember($org);
        OrganizationStaff::where('user_id', $staff->id)->update(['removed_at' => now()]);

        $this->signIn($staff->email)->assertSessionHasErrors('email');

        $this->assertSame('removed_staff', LoginEvent::where('user_id', $staff->id)->value('result'));
        $this->assertGuest();
    }

    public function test_an_account_sees_only_its_own_history(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        LoginEvent::create(['user_id' => $me->id, 'result' => 'success', 'device' => 'Chrome on Windows', 'ip' => '10.0.0.1', 'created_at' => now()]);
        LoginEvent::create(['user_id' => $other->id, 'result' => 'success', 'device' => 'Firefox on Linux', 'ip' => '10.9.9.9', 'created_at' => now()]);

        $this->actingAs($me)->get(route('profile.sign-ins'))
            ->assertOk()
            ->assertSee('10.0.0.1')
            ->assertDontSee('10.9.9.9')
            ->assertDontSee('Firefox on Linux');

        $this->get(route('profile.edit'))->assertOk()->assertSee('Sign-in history');
    }

    public function test_every_account_type_can_open_its_own_history(): void
    {
        $org = $this->organization();
        $admin = User::factory()->create(['role' => 'admin']);

        foreach ([$org->user, $admin] as $account) {
            $this->actingAs($account)->get(route('profile.sign-ins'))->assertOk();
        }
    }

    public function test_only_administrators_open_the_platform_record_and_it_lists_unknown_emails(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create();
        LoginEvent::create(['email_attempted' => 'guess@example.test', 'result' => 'failed', 'ip' => '10.1.1.1', 'created_at' => now()]);

        $this->actingAs($member)->get(route('admin.sign-ins.index'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.sign-ins.index'))
            ->assertOk()
            ->assertSee('guess@example.test')
            ->assertSee('No account with this email');

        $this->get(route('admin.sign-ins.index', ['result' => 'success']))->assertOk()->assertDontSee('guess@example.test');
        $this->get(route('admin.insights.index'))->assertOk();
    }

    public function test_managers_see_their_own_team_only_and_plain_staff_do_not_see_it(): void
    {
        $org = $this->organization();
        $manager = $this->staffMember($org, 'manager');
        $staff = $this->staffMember($org, 'staff');
        $outsider = User::factory()->create();

        LoginEvent::create(['user_id' => $staff->id, 'result' => 'success', 'device' => 'Edge on Windows', 'ip' => '10.2.2.2', 'created_at' => now()]);
        LoginEvent::create(['user_id' => $outsider->id, 'result' => 'success', 'device' => 'Firefox on Linux', 'ip' => '10.7.7.7', 'created_at' => now()]);

        $this->actingAs($org->user)->get(route('organization.sign-ins.index'))
            ->assertOk()->assertSee('10.2.2.2')->assertDontSee('10.7.7.7');
        $this->actingAs($manager)->get(route('organization.sign-ins.index'))->assertOk();
        $this->actingAs($staff)->get(route('organization.sign-ins.index'))->assertForbidden();
    }

    public function test_old_rows_are_cleared_and_deleting_an_account_deletes_its_history(): void
    {
        $user = User::factory()->create();
        LoginEvent::create(['user_id' => $user->id, 'result' => 'success', 'created_at' => now()->subDays(200)]);
        LoginEvent::create(['user_id' => $user->id, 'result' => 'success', 'created_at' => now()->subDay()]);

        $this->assertSame(1, LoginHistory::prune());
        $this->assertSame(1, LoginEvent::count());

        $user->delete();
        $this->assertSame(0, LoginEvent::count());
    }

    public function test_device_labels_are_short_and_never_the_full_user_agent(): void
    {
        $this->assertSame('Chrome on Windows', LoginHistory::device(self::CHROME_WINDOWS));
        $this->assertSame('Safari on iOS', LoginHistory::device(self::SAFARI_IPHONE));
        $this->assertSame('Firefox on Linux', LoginHistory::device('Mozilla/5.0 (X11; Linux x86_64; rv:127.0) Gecko/20100101 Firefox/127.0'));
        $this->assertSame('Unknown device', LoginHistory::device(''));
    }
}
