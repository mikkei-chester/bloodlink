<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\AuditCategories;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\PendingCommand;
use Tests\TestCase;

/**
 * The two server commands that make an administrator. There is no default admin account: only
 * someone with a terminal on the server can create the first one.
 */
class AdminAccountCommandTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(
        string $name = 'Ada Admin',
        string $email = 'ada@example.com',
        string $password = 'Password123',
        ?string $again = null,
    ): PendingCommand {
        return $this->artisan('bloodlink:create-admin')
            ->expectsQuestion('Name', $name)
            ->expectsQuestion('Email', $email)
            ->expectsQuestion('Password (hidden as you type)', $password)
            ->expectsQuestion('Type the password again', $again ?? $password);
    }

    public function test_a_fresh_install_has_no_administrator(): void
    {
        $this->seed();

        $this->assertSame(0, User::where('role', 'admin')->count());
    }

    public function test_create_admin_makes_a_confirmed_administrator_who_can_sign_in(): void
    {
        Notification::fake();

        $this->createAdmin(email: '  Ada@Example.com ')->assertSuccessful();

        $admin = User::sole();
        $this->assertSame('Ada Admin', $admin->name);
        $this->assertSame('ada@example.com', $admin->email);
        $this->assertSame('admin', $admin->role);
        $this->assertNotNull($admin->email_verified_at, 'an unconfirmed admin would get no security emails');
        $this->assertTrue(Hash::check('Password123', $admin->password));
        Notification::assertNothingSent();

        $this->post('/login', ['email' => 'ada@example.com', 'password' => 'Password123'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_create_admin_writes_a_system_audit_entry_under_accounts(): void
    {
        $this->createAdmin()->assertSuccessful();

        $entry = AuditLog::sole();
        $this->assertTrue($entry->by_system);
        $this->assertSame('accounts', AuditCategories::of($entry->action));
        $this->assertStringContainsString('ada@example.com', $entry->description);
        $this->assertStringNotContainsString('Password123', $entry->description);
    }

    public function test_create_admin_refuses_an_email_that_already_has_an_account(): void
    {
        $member = User::factory()->create(['email' => 'ada@example.com']);

        $this->artisan('bloodlink:create-admin')
            ->expectsQuestion('Name', 'Ada Admin')
            ->expectsQuestion('Email', 'ADA@example.com')
            ->expectsOutputToContain('bloodlink:make-admin ada@example.com')
            ->assertFailed();

        $this->assertSame(1, User::count());
        $this->assertNotSame('admin', $member->fresh()->role);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_create_admin_refuses_a_weak_password(): void
    {
        $this->createAdmin(password: 'password')->assertFailed();

        $this->assertSame(0, User::count());
    }

    public function test_create_admin_refuses_passwords_that_do_not_match(): void
    {
        $this->createAdmin(again: 'Password124')->assertFailed();

        $this->assertSame(0, User::count());
    }

    public function test_create_admin_does_not_run_without_someone_to_answer(): void
    {
        $this->artisan('bloodlink:create-admin', ['--no-interaction' => true])
            ->expectsOutputToContain('needs a terminal')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }

    public function test_make_admin_writes_an_audit_entry_only_when_it_changes_the_role(): void
    {
        $member = User::factory()->create();

        $this->artisan('bloodlink:make-admin', ['email' => $member->email])->assertSuccessful();
        $this->artisan('bloodlink:make-admin', ['email' => $member->email])->assertSuccessful();

        $entry = AuditLog::sole();
        $this->assertSame('Role Changed', $entry->action);
        $this->assertTrue($entry->by_system);
        $this->assertStringContainsString($member->email, $entry->description);
    }
}
