<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use App\Notifications\StaffInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * A staff invitation is a password reset link, but the person has never had a password: the page
 * they land on must say "Choose your password", not "Reset your password", as the email does.
 */
class StaffInvitationPageTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_the_invitation_link_opens_a_choose_your_password_page(): void
    {
        Notification::fake();
        $org = $this->organization();

        $this->actingAs($org->user)->post(route('organization.staff.store'), ['name' => 'Rosa Reyes', 'email' => 'rosa@clinic.test', 'role' => 'staff']);
        $rosa = User::where('email', 'rosa@clinic.test')->firstOrFail();

        $url = null;
        Notification::assertSentTo($rosa, StaffInvitation::class, function (StaffInvitation $n) use ($rosa, &$url) {
            $url = $n->toMail($rosa)->actionUrl;

            return true;
        });

        auth()->logout();
        $this->get($url)->assertOk()
            ->assertSee('Choose your password')
            ->assertSee('Save password')
            ->assertDontSee('Reset your password')
            ->assertDontSee('get back to saving lives');
    }

    public function test_a_forgotten_password_link_still_says_reset(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk()
            ->assertSee('Reset your password')
            ->assertDontSee('Choose your password');
    }

    public function test_choosing_the_password_from_an_invitation_says_it_is_set(): void
    {
        $org = $this->organization();
        $rosa = User::factory()->unverified()->create(['email' => 'rosa@clinic.test']);
        $org->staff()->create(['user_id' => $rosa->id, 'role' => 'staff', 'added_by' => $org->user_id]);
        $token = Password::createToken($rosa);

        $this->post(route('password.store'), [
            'token' => $token, 'email' => 'rosa@clinic.test', 'welcome' => 1,
            'password' => 'Password123', 'password_confirmation' => 'Password123',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Your password is set. You can sign in now.');

        $this->assertTrue($rosa->fresh()->hasVerifiedEmail());
    }
}
