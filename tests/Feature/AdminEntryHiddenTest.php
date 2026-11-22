<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The public site and the login page do not advertise an administrator sign-in (decided 2026-11-22).
 * Administrators use the same form; the account decides the portal.
 */
class AdminEntryHiddenTest extends TestCase
{
    use RefreshDatabase;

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
}
