<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\DonationDrive;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\AlsoSentByEmail;
use App\Notifications\VerifyEmailNotification;
use App\Support\SystemHealth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Mail\SentMessage;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\RawMessage;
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

    public function test_a_link_that_ran_out_or_belongs_to_another_account_explains_itself_instead_of_a_403(): void
    {
        $user = User::factory()->unverified()->create();
        $other = User::factory()->unverified()->create();

        // Run out: the old link is refused with a way forward, not a bare 403.
        $old = URL::temporarySignedRoute('verification.verify', now()->subMinute(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->actingAs($user)->get($old)->assertRedirect(route('dashboard'))
            ->assertSessionHas('portal_notice', fn ($n) => str_contains($n, 'run out'));
        $this->assertFalse($user->fresh()->hasVerifiedEmail());

        // Tampered with: same answer.
        $this->actingAs($user)->get($this->confirmLink($user).'x')->assertRedirect()->assertSessionHas('portal_notice', fn ($n) => str_contains($n, 'run out'));
        $this->assertFalse($user->fresh()->hasVerifiedEmail());

        // Opened while signed in to another account: neither account is confirmed, and the other email is not named.
        $this->actingAs($other)->get($this->confirmLink($user))->assertRedirect()
            ->assertSessionHas('portal_notice', fn ($n) => str_contains($n, 'different BloodLink account') && ! str_contains($n, $user->email));
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->assertFalse($other->fresh()->hasVerifiedEmail());

        // Signed out: sign in first, then the link opens and confirms.
        auth()->logout();
        $link = $this->confirmLink($user);
        $this->get($link)->assertRedirect(route('login'));
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect($link);
        $this->get($link)->assertRedirect(route('dashboard'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        // Opening it again later just says so.
        $this->get($link)->assertSessionHas('portal_notice', 'Your email address is already confirmed.');
    }

    public function test_the_link_lasts_a_day_and_the_email_says_so(): void
    {
        $user = User::factory()->unverified()->create();
        $this->assertSame(1440, config('auth.verification.expire'));

        $mail = (new VerifyEmailNotification)->toMail($user);
        $this->assertStringContainsString('24 hours', implode(' ', $mail->outroLines));

        // A link from the email, opened 23 hours later, still works.
        preg_match('/href="([^"]+verify-email[^"]+)"/', (string) $mail->render(), $m);
        $link = html_entity_decode($m[1]);
        $this->travel(23)->hours();
        $this->actingAs($user)->get($link)->assertSessionHas('portal_notice', 'Your email address is confirmed. Thank you.');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_a_refused_email_is_admitted_on_the_banner_and_shown_on_system_health(): void
    {
        config(['mail.default' => 'smtp']);
        $user = User::factory()->unverified()->create();
        Notification::shouldReceive('send')->andThrow(new \RuntimeException('Expected response code "235" but got code "535"'));

        $this->assertFalse($user->sendEmailVerificationNotification());

        $this->actingAs($user)->from(route('dashboard'))->post(route('verification.send'))
            ->assertSessionHas('status', 'verification-link-failed');
        $this->get(route('dashboard'))->assertSee('We could not send the email just now')->assertDontSee('A new link is on its way');

        $mail = collect(SystemHealth::checks())->firstWhere('key', 'mail');
        $this->assertSame('warn', $mail['status']);
        $this->assertStringContainsString('MAIL_PASSWORD', $mail['detail']);

        // The next email the server accepts clears the warning.
        event(new MessageSent(new SentMessage(new \Symfony\Component\Mailer\SentMessage(new RawMessage('x'), new Envelope(new Address('a@example.com'), [new Address('b@example.com')])))));
        $this->assertSame('ok', collect(SystemHealth::checks())->firstWhere('key', 'mail')['status']);
    }
}
