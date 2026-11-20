<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\DonationDrive;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\AlsoSentByEmail;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Email confirmation (switched on 2026-11-20): signing in still works, but posting a request, offering
 * help, drive sign-ups, donor cards and organization approval wait for a confirmed address, and no
 * notification email goes to an address nobody has confirmed.
 */
class EmailConfirmationTest extends TestCase
{
    use RefreshDatabase;

    private function confirmLink(User $user): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ]);
    }

    public function test_signing_up_sends_a_link_and_holds_back_requests_offers_drives_and_donor_cards(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'New Member',
            'email' => 'new@example.com',
            'city' => 'Panabo City',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'terms' => '1',
        ])->assertRedirect(route('dashboard'));

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmailNotification::class);

        // The account works and says what is waiting.
        $this->get(route('dashboard'))->assertOk()->assertSee('Please confirm your email')->assertSee('new@example.com');

        // The actions that reach other people send them to the "confirm your email" page.
        $notice = route('verification.notice');
        $this->get(route('ui.request-donation'))->assertRedirect($notice);
        $this->post(route('requests.store'))->assertRedirect($notice);
        $this->get(route('donors.create'))->assertRedirect($notice);
        $this->post(route('donors.store'))->assertRedirect($notice);
        $org = Organization::create(['user_id' => User::factory()->create()->id, 'org_name' => 'Test Blood Bank', 'org_type' => 'blood_bank', 'verification_status' => 'approved', 'city' => 'Panabo City']);
        $request = BloodRequest::create([
            'requester_id' => User::factory()->create()->id, 'organization_id' => $org->id, 'blood_type_needed' => 'O+',
            'units_needed' => 1, 'hospital_location' => 'Rivera Hospital', 'city' => 'Panabo City', 'status' => 'open', 'priority_confirmed' => false,
        ]);
        $drive = DonationDrive::create(['organization_id' => $org->id, 'title' => 'Plaza Drive', 'city' => 'Panabo City', 'date' => now()->localDate()->addWeek()->toDateString(), 'status' => 'upcoming']);
        $this->post(route('requests.respond', $request))->assertRedirect($notice);
        $this->post(route('ui.drives.signup', $drive))->assertRedirect($notice);
        $this->assertDatabaseCount('responses', 0);
        $this->assertDatabaseCount('drive_signups', 0);
        $this->get($notice)->assertOk()->assertSee('Confirm your email first')->assertSee('Back to BloodLink');

        // Asking for another link sends one.
        $this->post(route('verification.send'))->assertSessionHas('status', 'verification-link-sent');
        Notification::assertSentToTimes($user, VerifyEmailNotification::class, 2);

        // Opening the link confirms the address, notes it in the audit log and opens the portal.
        $this->get($this->confirmLink($user))->assertRedirect(route('dashboard'))->assertSessionHas('portal_notice');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertTrue(AuditLog::where('action', 'Email Confirmed')->where('admin_id', $user->id)->exists());
        $this->get(route('ui.request-donation'))->assertOk();
        $this->get(route('dashboard'))->assertDontSee('Please confirm your email');
    }

    public function test_notification_emails_go_only_to_a_confirmed_address(): void
    {
        $notification = new class
        {
            use AlsoSentByEmail;

            public function toArray($notifiable): array
            {
                return ['title' => 'Test'];
            }
        };

        $this->assertSame(['database', 'mail'], $notification->via(User::factory()->create()));
        $this->assertSame(['database'], $notification->via(User::factory()->unverified()->create()));
    }

    public function test_a_new_email_address_has_to_be_confirmed_again(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'email' => 'changed@example.com', 'city' => 'Panabo City']);

        $this->assertSame('changed@example.com', $user->fresh()->email);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    public function test_choosing_a_password_from_an_emailed_link_confirms_the_address(): void
    {
        // A staff invitation is a password reset link, so this is how staff confirm their work email.
        $staff = User::factory()->unverified()->create();
        $token = Password::createToken($staff);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $staff->email,
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertRedirect(route('login'));

        $this->assertTrue($staff->fresh()->hasVerifiedEmail());
    }

    public function test_an_organization_is_approved_only_once_its_applicant_has_confirmed_their_email(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->unverified()->create();
        $org = Organization::create([
            'user_id' => $owner->id, 'org_name' => 'Unconfirmed Clinic', 'org_type' => 'hospital',
            'verification_status' => 'pending', 'city' => 'Panabo City',
        ]);

        $this->actingAs($admin)->get(route('admin.organizations.index'))->assertSee('Email not confirmed');
        $this->actingAs($admin)->post(route('admin.organizations.approve', $org))->assertSessionHas('error');
        $this->assertSame('pending', $org->fresh()->verification_status);

        // The applicant sees why on their application page and can confirm from there.
        $this->actingAs($owner)->get(route('organizations.show', $org))->assertSee('Your organization can be approved once you do');
        $this->actingAs($owner)->get($this->confirmLink($owner))->assertRedirect(route('organizations.show', $org));

        $this->actingAs($admin)->post(route('admin.organizations.approve', $org))->assertSessionHas('success');
        $this->assertSame('approved', $org->fresh()->verification_status);
    }
}
