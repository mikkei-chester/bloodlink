<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\AdminNewDeviceSignIn;
use App\Notifications\AdminSignInLockout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * The public site and the login page do not advertise an administrator sign-in (decided 2026-11-22).
 * Administrators use the same form; the account decides the portal.
 */
class AdminEntryHiddenTest extends TestCase
{
    use RefreshDatabase;

    private const CHROME_WINDOWS = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36';

    private const SAFARI_IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';

    public function test_the_landing_page_has_no_admin_login_link(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('portal=admin', $html);
        $this->assertStringNotContainsString('Platform management', $html);
    }

    public function test_the_login_page_has_no_administrator_sign_in_link(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Administrator?')
            ->assertDontSee('data-switch-portal="admin"', false);
    }

    public function test_an_administrator_signs_in_on_the_normal_form_and_reaches_the_admin_side(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post(route('login'), ['email' => $admin->email, 'password' => 'password', 'portal' => 'donor'])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('portal_notice');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_addresses_look_missing_to_signed_in_non_admins_but_a_guest_is_sent_to_sign_in(): void
    {
        // Not "forbidden": the public site no longer links to the admin side, so its addresses do not confirm they exist.
        $this->actingAs(User::factory()->create())->get('/admin')->assertNotFound();
        $this->actingAs(User::factory()->create())->post('/admin/organizations/1/approve')->assertNotFound();

        // A guest (an administrator whose session expired, say) goes to the login page like on any portal.
        $this->post(route('logout'));
        $this->get('/admin')->assertRedirect('/login');
    }

    private function signInFrom(User $user, string $agent): void
    {
        $this->withHeader('User-Agent', $agent)
            ->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect();
        $this->post(route('logout'));
    }

    public function test_an_administrator_is_told_about_a_sign_in_from_a_new_device_only(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->signInFrom($admin, self::CHROME_WINDOWS);                       // the first sign-in is not "new"
        Notification::assertNothingSent();

        $this->signInFrom($admin, self::CHROME_WINDOWS);                       // same device
        Notification::assertNothingSent();

        $this->signInFrom($admin, self::SAFARI_IPHONE);                        // a device never seen before
        Notification::assertSentToTimes($admin, AdminNewDeviceSignIn::class, 1);
    }

    public function test_other_accounts_are_not_sent_the_new_device_alert(): void
    {
        Notification::fake();
        $member = User::factory()->create();

        $this->signInFrom($member, self::CHROME_WINDOWS);
        $this->signInFrom($member, self::SAFARI_IPHONE);

        Notification::assertNotSentTo($member, AdminNewDeviceSignIn::class);
    }

    public function test_the_admin_side_and_the_login_page_ask_search_engines_not_to_list_them(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->get(route('login'))->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->actingAs($admin)->get('/admin')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->actingAs($admin)->get(route('admin.sign-ins.index'))->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        // The public pages stay listable, and robots.txt does not name the admin address.
        $this->get('/')->assertHeaderMissing('X-Robots-Tag');
        $this->assertStringNotContainsString('admin', strtolower((string) file_get_contents(public_path('robots.txt'))));
    }

    public function test_an_administrator_is_told_once_when_their_sign_in_is_locked(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);

        foreach (range(1, 9) as $i) {
            $this->withHeader('User-Agent', self::CHROME_WINDOWS)
                ->post(route('login'), ['email' => $admin->email, 'password' => 'Wrong-Password1']);
        }

        // Several blocked attempts, one alert.
        Notification::assertSentToTimes($admin, AdminSignInLockout::class, 1);
    }

    public function test_a_locked_member_account_gets_no_lockout_alert(): void
    {
        Notification::fake();
        $member = User::factory()->create();

        foreach (range(1, 7) as $i) {
            $this->post(route('login'), ['email' => $member->email, 'password' => 'Wrong-Password1']);
        }

        Notification::assertNotSentTo($member, AdminSignInLockout::class);
    }

    public function test_the_alert_names_the_device_and_links_to_the_sign_in_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->signInFrom($admin, self::CHROME_WINDOWS);
        $this->signInFrom($admin, self::SAFARI_IPHONE);

        $this->actingAs($admin)->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertSee('New sign-in to your administrator account from Safari on iOS.')
            ->assertSee(route('admin.sign-ins.index'), false)
            ->assertSee('If this was not you, change your password now');
    }
}
