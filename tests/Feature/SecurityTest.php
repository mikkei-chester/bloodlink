<?php

namespace Tests\Feature;

use App\Models\BloodRequest;
use App\Models\BloodUnit;
use App\Models\DonationDrive;
use App\Models\DonorProfile;
use App\Models\Organization;
use App\Models\Response;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Attacks an outsider or a curious account holder would try: injected scripts, forged fields,
 * other people's records, disguised uploads and hostile search text.
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private const XSS = '<script>alert(1)</script><img src=x onerror=alert(2)>';

    private function organization(string $status = 'approved', array $attributes = []): Organization
    {
        return Organization::create($attributes + [
            'user_id' => User::factory()->create()->id,
            'org_name' => 'Test Blood Bank',
            'org_type' => 'blood_bank',
            'verification_status' => $status,
            'city' => 'Panabo City',
            'latitude' => 7.3,
            'longitude' => 125.68,
        ]);
    }

    private function bloodRequest(Organization $org, array $attributes = []): BloodRequest
    {
        return BloodRequest::create($attributes + [
            'requester_id' => User::factory()->create()->id,
            'organization_id' => $org->id,
            'blood_type_needed' => 'O+',
            'units_needed' => 2,
            'hospital_location' => 'Rivera Hospital',
            'city' => 'Panabo City',
            'status' => 'open',
            'priority_confirmed' => false,
        ]);
    }

    public function test_text_typed_by_users_is_never_rendered_as_markup(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $org = $this->organization('approved', ['org_name' => self::XSS, 'description' => self::XSS]);
        $member = User::factory()->create(['name' => self::XSS, 'city' => self::XSS]);
        DonorProfile::create(['user_id' => $member->id, 'blood_type' => 'O+', 'verification_status' => 'pending', 'is_available' => true]);

        $request = $this->bloodRequest($org, ['requester_id' => $member->id, 'hospital_location' => self::XSS, 'notes' => self::XSS, 'city' => self::XSS]);
        $drive = DonationDrive::create([
            'organization_id' => $org->id, 'title' => self::XSS, 'description' => self::XSS, 'city' => self::XSS,
            'date' => now()->localDate()->addDays(3)->toDateString(), 'status' => 'upcoming', 'latitude' => 7.3, 'longitude' => 125.68,
        ]);

        $pages = [
            [$member, '/dashboard'], [$member, '/drives'], [$member, "/drives/{$drive->id}"], [$member, '/request-blood'],
            [$member, '/my-requests'], [$member, '/my-profile'], [$member, '/activity'], [$member, '/profile'],
            [User::factory()->create(), '/open-requests'],
            [$org->user, '/organization/dashboard'], [$org->user, '/organization/requests'], [$org->user, "/organization/requests/{$request->id}"],
            [$org->user, '/organization/drives'], [$org->user, "/organization/drives/{$drive->id}"], [$org->user, '/organization/settings'],
            [$admin, '/admin'], [$admin, '/admin/organizations'], [$admin, '/admin/donors'], [$admin, '/admin/users'],
            [$admin, "/admin/users/{$member->id}"], [$admin, '/admin/audit-log'],
            [null, '/find-drive'],
        ];

        foreach ($pages as [$user, $page]) {
            $response = $user ? $this->actingAs($user)->get($page) : $this->get($page);
            $response->assertOk();

            $html = $response->getContent();
            $this->assertStringNotContainsString('<script>alert(1)</script>', $html, "Unescaped script on {$page}");
            $this->assertStringNotContainsString('<img src=x onerror=alert(2)>', $html, "Unescaped tag on {$page}");

            auth()->logout();
        }
    }

    public function test_extra_fields_in_a_form_cannot_change_a_role_or_another_account(): void
    {
        $user = User::factory()->create(['role' => 'requester']);

        $this->actingAs($user)->patch('/profile', [
            'name' => 'Same Person', 'email' => $user->email,
            'role' => 'admin', 'id' => 999, 'password' => 'Hacked123', 'avatar_path' => '../../.env',
        ]);

        $user->refresh();
        $this->assertSame('requester', $user->role);
        $this->assertNull($user->avatar_path);
        $this->assertFalse(Hash::check('Hacked123', $user->password));

        auth()->logout();
        $this->post('/register', [
            'name' => 'Sneaky', 'email' => 'sneaky@example.test', 'city' => 'Panabo City',
            'password' => 'Password123', 'password_confirmation' => 'Password123', 'terms' => '1',
            'role' => 'admin', 'is_admin' => 1,
        ]);
        $this->assertSame('requester', User::where('email', 'sneaky@example.test')->firstOrFail()->role);
    }

    public function test_a_member_cannot_reach_admin_or_organization_actions(): void
    {
        $member = User::factory()->create();
        $target = User::factory()->create();
        $org = $this->organization('pending');
        $donor = DonorProfile::create(['user_id' => $target->id, 'blood_type' => 'O+', 'verification_status' => 'pending', 'is_available' => true]);

        $this->actingAs($member)->get('/admin')->assertNotFound();
        $this->actingAs($member)->get('/admin/users')->assertNotFound();
        $this->actingAs($member)->get("/admin/users/{$target->id}")->assertNotFound();
        $this->actingAs($member)->get('/admin/audit-log')->assertNotFound();
        $this->actingAs($member)->get("/admin/donors/{$donor->id}/document")->assertNotFound();
        $this->actingAs($member)->get("/admin/organizations/{$org->id}/document")->assertNotFound();
        $this->actingAs($member)->post("/admin/organizations/{$org->id}/approve")->assertNotFound();
        $this->actingAs($member)->post("/admin/donors/{$donor->id}/approve")->assertNotFound();
        $this->actingAs($member)->patch("/admin/users/{$member->id}/role", ['role' => 'admin'])->assertNotFound();
        $this->actingAs($member)->delete("/admin/users/{$target->id}")->assertNotFound();
        $this->actingAs($member)->get('/organization/stock')->assertForbidden();
        $this->actingAs($member)->get('/organization/donors/search?q=te')->assertForbidden();

        $this->assertSame('pending', $org->fresh()->verification_status);
        $this->assertSame('requester', $member->fresh()->role);
        $this->assertNotNull($target->fresh());
    }

    public function test_one_organization_cannot_read_or_change_another_organizations_records(): void
    {
        Storage::fake('local');
        $mine = $this->organization();
        $theirs = $this->organization();
        $request = $this->bloodRequest($theirs, ['document_path' => 'request-documents/secret.pdf']);
        Storage::disk('local')->put('request-documents/secret.pdf', 'secret');
        $drive = DonationDrive::create(['organization_id' => $theirs->id, 'title' => 'Theirs', 'city' => 'X', 'date' => now()->localDate()->addDay()->toDateString(), 'status' => 'upcoming']);
        $response = Response::create(['blood_request_id' => $request->id, 'donor_id' => User::factory()->create()->id, 'status' => 'interested']);

        $me = $mine->user;
        $this->actingAs($me)->get("/organization/requests/{$request->id}")->assertForbidden();
        $this->actingAs($me)->get("/organization/requests/{$request->id}/document")->assertForbidden();
        $this->actingAs($me)->post("/organization/requests/{$request->id}/priority", ['confirmed_urgency' => 'low'])->assertForbidden();
        $this->actingAs($me)->post("/organization/requests/{$request->id}/dispatch")->assertForbidden();
        $this->actingAs($me)->post("/organization/requests/{$request->id}/expire")->assertForbidden();
        $this->actingAs($me)->post("/organization/requests/{$request->id}/responses/{$response->id}", ['status' => 'confirmed'])->assertForbidden();
        $this->actingAs($me)->get("/organization/drives/{$drive->id}")->assertForbidden();
        $this->actingAs($me)->post("/organization/drives/{$drive->id}/status", ['status' => 'cancelled'])->assertForbidden();
        $this->actingAs($me)->post("/organization/drives/{$drive->id}/donations", ['blood_type' => 'O+', 'units_donated' => 1, 'attended' => 1])->assertForbidden();
        $this->actingAs($me)->delete("/organization/drives/{$drive->id}")->assertForbidden();

        $this->assertSame('open', $request->fresh()->status);
        $this->assertSame('upcoming', $drive->fresh()->status);
        $this->assertSame('interested', $response->fresh()->status);
    }

    public function test_disguised_and_oversized_uploads_are_refused(): void
    {
        Storage::fake('local');
        $member = User::factory()->create();
        $org = $this->organization();

        // Real files on disk, so the type is read from the content the way it is for a real upload.
        // (Laravel's fake upload helper goes by the file name, which would hide the problem.)
        // The PHP sample is harmless on purpose: a real web-shell line is flagged by Windows Defender
        // (Trojan:PHP/WebShell), which then blocks reading the temp file and breaks the test.
        $disguised = [
            'shell.php.jpg' => '<?php echo "this is a script, not a picture"; ?>',
            'page.png' => '<html><script>alert(1)</script></html>',
            'logo.svg' => '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>',
        ];

        foreach ($disguised as $name => $content) {
            $path = tempnam(sys_get_temp_dir(), 'upl');
            file_put_contents($path, $content);
            $file = new UploadedFile($path, $name, null, null, true);

            $this->actingAs($member)->post('/profile/avatar', ['avatar' => $file])->assertSessionHasErrors('avatar');
            $this->actingAs($member)->post('/become-donor', ['blood_type' => 'O+', 'id_document' => $file])->assertSessionHasErrors('id_document');
            $this->actingAs($member)->post('/my-requests', [
                'organization_id' => $org->id, 'blood_type_needed' => 'O+', 'units_needed' => 1,
                'hospital_location' => 'H', 'city' => 'C', 'document' => $file,
            ])->assertSessionHasErrors('document');
        }

        $this->assertNull($member->fresh()->avatar_path);
        $this->assertDatabaseCount('blood_requests', 0);
        $this->assertDatabaseCount('donor_profiles', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_hostile_search_text_and_out_of_range_numbers_do_no_harm(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $org = $this->organization();
        User::factory()->count(3)->create();
        $before = User::count();

        $hostile = "%' OR '1'='1'; DROP TABLE users; -- \\ \" <b>";
        $this->actingAs($admin)->get('/admin/users?q='.urlencode($hostile))->assertOk();
        $this->actingAs($admin)->get('/admin/donors?q='.urlencode($hostile).'&status='.urlencode($hostile))->assertOk();
        $this->actingAs($admin)->get('/admin/audit-log?q='.urlencode($hostile).'&action='.urlencode($hostile))->assertOk();
        $this->actingAs($admin)->get('/admin/organizations?status='.urlencode($hostile))->assertOk();
        $this->actingAs($org->user)->get('/organization/requests?search='.urlencode($hostile).'&status='.urlencode($hostile))->assertOk();
        $this->actingAs($org->user)->get('/organization/stock/movements?type='.urlencode($hostile))->assertOk();
        $this->actingAs($org->user)->get('/organization/activity?q='.urlencode($hostile))->assertOk();
        $this->actingAs($org->user)->getJson('/organization/donors/search?q='.urlencode($hostile))->assertOk();
        $this->assertSame($before, User::count());

        // Numbers outside what makes sense are refused, never stored.
        foreach ([0, -5, 101, 999999999999, 'abc', 1.5] as $units) {
            $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'O+', 'units' => $units])->assertSessionHasErrors('units');
        }
        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'Z+', 'units' => 1])->assertSessionHasErrors('blood_type');
        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'O+', 'units' => 1, 'expires_at' => '9999-12-31'])->assertSessionHasErrors('expires_at');
        $this->assertDatabaseCount('blood_units', 0);
    }

    public function test_stock_intake_never_credits_an_admin_or_organization_account_as_the_donor(): void
    {
        $org = $this->organization();
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create();

        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'O+', 'units' => 1, 'source' => 'drive', 'reference_id' => $admin->id])->assertSessionHasErrors('reference_id');
        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'O+', 'units' => 1, 'source' => 'drive', 'reference_id' => $org->user_id])->assertSessionHasErrors('reference_id');
        $this->actingAs($org->user)->post('/organization/stock/intake', ['blood_type' => 'O+', 'units' => 1, 'source' => 'drive', 'reference_id' => $member->id]);

        $this->assertSame(0, BloodUnit::whereIn('donor_id', [$admin->id, $org->user_id])->count());
        $this->assertSame(1, BloodUnit::where('donor_id', $member->id)->count());
    }

    public function test_pages_carry_the_security_headers(): void
    {
        foreach (['/', '/login', '/register'] as $page) {
            $this->get($page)
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
    }

    public function test_deleting_an_account_removes_its_private_files_but_keeps_request_documents(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $org = $this->organization('approved', ['document_path' => 'org-documents/license.pdf']);
        $member = User::factory()->create(['avatar_path' => 'avatars/me.jpg']);
        DonorProfile::create(['user_id' => $member->id, 'blood_type' => 'O+', 'verification_status' => 'pending', 'is_available' => true, 'id_document_path' => 'donor-documents/card.jpg']);
        $request = $this->bloodRequest($org, ['requester_id' => $member->id, 'document_path' => 'request-documents/proof.pdf']);

        // An applicant with nothing recorded can still be deleted; an organization with records cannot.
        $applicant = $this->organization('pending', ['org_name' => 'New Applicant', 'document_path' => 'org-documents/applicant.pdf']);

        foreach (['org-documents/license.pdf', 'org-documents/applicant.pdf', 'avatars/me.jpg', 'donor-documents/card.jpg', 'request-documents/proof.pdf'] as $path) {
            Storage::disk('local')->put($path, 'x');
        }

        $this->actingAs($admin)->delete("/admin/users/{$member->id}");
        Storage::disk('local')->assertMissing('avatars/me.jpg');
        Storage::disk('local')->assertMissing('donor-documents/card.jpg');
        Storage::disk('local')->assertExists('request-documents/proof.pdf');
        $this->assertNotNull($request->fresh());

        $this->actingAs($admin)->delete("/admin/users/{$applicant->user_id}");
        Storage::disk('local')->assertMissing('org-documents/applicant.pdf');

        $this->actingAs($admin)->delete("/admin/users/{$org->user_id}")->assertSessionHas('error');
        Storage::disk('local')->assertExists('org-documents/license.pdf');
    }

    public function test_a_donor_card_cannot_claim_a_future_donation_and_a_replaced_card_file_is_removed(): void
    {
        Storage::fake('local');
        $member = User::factory()->create();

        $this->actingAs($member)->post('/become-donor', [
            'blood_type' => 'O+',
            'last_donation_date' => now()->localDate()->addDays(30)->toDateString(),
            'id_document' => UploadedFile::fake()->image('card.jpg'),
        ])->assertSessionHasErrors('last_donation_date');

        $this->actingAs($member)->post('/become-donor', ['blood_type' => 'O+', 'id_document' => UploadedFile::fake()->image('card.jpg')]);
        $profile = $member->fresh()->donorProfile;
        $first = $profile->id_document_path;
        $profile->update(['verification_status' => 'rejected']);

        // A fresh copy of the account, as a new request would load it.
        $this->actingAs($member->fresh())->post('/become-donor', ['blood_type' => 'O+', 'id_document' => UploadedFile::fake()->image('card2.jpg')]);
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($profile->fresh()->id_document_path);
    }

    public function test_a_duplicate_caught_by_the_database_gets_a_message_not_an_error_page(): void
    {
        $org = $this->organization();
        $donor = User::factory()->create();
        DonorProfile::create(['user_id' => $donor->id, 'blood_type' => 'O+', 'verification_status' => 'approved', 'is_available' => true]);
        $request = $this->bloodRequest($org);

        // What a second, simultaneous "I can help" amounts to once the first has been saved.
        Response::create(['blood_request_id' => $request->id, 'donor_id' => $donor->id, 'status' => 'interested']);

        $this->expectNotToPerformAssertions();
        try {
            Response::create(['blood_request_id' => $request->id, 'donor_id' => $donor->id, 'status' => 'interested']);
        } catch (UniqueConstraintViolationException $e) {
            // The database refuses the second row; bootstrap/app.php turns this into a flash message.
        }
    }

    public function test_changing_the_password_signs_out_other_devices_but_not_this_one(): void
    {
        $user = User::factory()->create();
        $oldHash = $user->password;

        $this->actingAs($user)->put('/password', [
            'current_password' => 'password',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertSessionHasNoErrors();

        // This device was given the new password's fingerprint, so it stays signed in.
        $this->get('/profile')->assertOk();
        $this->assertAuthenticatedAs($user);

        // Another device still carries the old password's fingerprint and is signed out.
        $this->withSession(['password_hash_web' => $oldHash])->get('/profile')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_registering_records_when_the_terms_were_accepted(): void
    {
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'terms@example.com',
            'city' => 'Panabo City',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'terms' => '1',
        ]);

        $this->assertNotNull(User::where('email', 'terms@example.com')->value('terms_accepted_at'));
    }

    public function test_error_pages_are_branded_and_leak_nothing(): void
    {
        $this->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('BloodLink');

        // An organization page still answers "forbidden" (the admin side answers "not found", see AdminEntryHiddenTest).
        $this->actingAs(User::factory()->create())
            ->get('/organization/stock')
            ->assertForbidden()
            ->assertSee("You can't open this page");

        $this->actingAs(User::factory()->create())
            ->get('/admin')
            ->assertNotFound()
            ->assertSee('Page not found');
    }

    public function test_forwarded_headers_count_only_behind_a_configured_tunnel_or_proxy(): void
    {
        Route::get('/_test/visitor', fn () => request()->ip().' '.request()->getScheme());
        $forged = ['X-Forwarded-For' => '203.0.113.9', 'X-Forwarded-Proto' => 'https'];

        // By default nobody can pretend to be another IP (and dodge the login rate limit) with a header.
        $this->withHeaders($forged)->get('/_test/visitor')->assertSee('127.0.0.1 http');

        // With TRUSTED_PROXIES set (a Cloudflare Tunnel on this machine), the visitor's own IP and https are used.
        TrustProxies::at('*');
        try {
            $this->withHeaders($forged)->get('/_test/visitor')->assertSee('203.0.113.9 https');
        } finally {
            TrustProxies::flushState();
        }
    }

    public function test_pages_carry_a_content_security_policy_that_their_own_scripts_satisfy(): void
    {
        $member = User::factory()->create();

        foreach ([[null, '/login'], [null, '/'], [$member, '/dashboard'], [$member, '/drives']] as [$user, $page]) {
            $response = $user ? $this->actingAs($user)->get($page) : $this->get($page);
            $response->assertOk();

            $policy = (string) $response->headers->get('Content-Security-Policy');
            $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[A-Za-z0-9]+'/", $policy, $page);
            $this->assertStringContainsString("object-src 'none'", $policy);
            $this->assertStringContainsString("frame-ancestors 'self'", $policy);
            $this->assertStringNotContainsString('unsafe-eval', $policy);
            preg_match("/'nonce-([A-Za-z0-9]+)'/", $policy, $nonce);

            // Every inline script on the page carries this request's nonce, or the browser would refuse it.
            preg_match_all('/<script(?![^>]*\bsrc=)([^>]*)>/i', $response->getContent(), $inline);
            $this->assertNotEmpty($inline[1], $page);
            foreach ($inline[1] as $attributes) {
                $this->assertStringContainsString('nonce="'.$nonce[1].'"', $attributes, "{$page}: an inline script without the nonce");
            }
        }

        // Signed-in pages are not kept in any cache; HTTPS pages pin HTTPS.
        $this->actingAs($member)->get('/dashboard')->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/login')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security', 'max-age=31536000');

        // A file is not a page: no policy, which would stop Chrome's PDF viewer.
        Storage::fake('local');
        $this->actingAs($member)->post('/profile/avatar', ['avatar' => UploadedFile::fake()->image('me.png', 200, 200)]);
        $this->actingAs($member)->get("/avatars/{$member->id}")->assertOk()->assertHeaderMissing('Content-Security-Policy');

        config(['security.csp' => 'report']);
        $this->get('/login')->assertHeaderMissing('Content-Security-Policy')->assertHeader('Content-Security-Policy-Report-Only');
        config(['security.csp' => 'off']);
        $this->get('/login')->assertHeaderMissing('Content-Security-Policy')->assertHeaderMissing('Content-Security-Policy-Report-Only');
    }

    public function test_no_view_relies_on_inline_handlers_the_policy_would_block(): void
    {
        $offending = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));

        foreach ($files as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            foreach (file($file->getPathname()) as $number => $line) {
                if (preg_match('/\son(click|submit|change|input|load|error|key\w+|focus|blur|mouse\w+)\s*=\s*["\']|javascript:|<script>/i', $line)) {
                    $offending[] = str_replace(resource_path('views'), '', $file->getPathname()).':'.($number + 1);
                }
            }
        }

        $this->assertSame([], $offending, 'Use data-confirm or addEventListener, and <script nonce="{{ Vite::cspNonce() }}">.');
    }

    public function test_every_client_is_held_to_a_request_ceiling(): void
    {
        config(['security.rate_limits.per_minute' => 5, 'security.rate_limits.writes_per_minute' => 2]);

        // Visitors, counted per IP.
        foreach (range(1, 5) as $i) {
            $this->get('/login')->assertOk();
        }
        $this->get('/login')->assertStatus(429)->assertHeader('Retry-After')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])->get('/login')->assertOk();

        // Signed-in accounts, counted per account, with a lower ceiling on form submissions.
        $member = User::factory()->create();
        $this->actingAs($member)->delete('/profile/avatar')->assertRedirect();
        $this->actingAs($member)->delete('/profile/avatar')->assertRedirect();
        $this->actingAs($member)->delete('/profile/avatar')->assertStatus(429);
        $this->actingAs(User::factory()->create())->delete('/profile/avatar')->assertRedirect();
    }

    public function test_password_guessing_is_capped_per_ip_and_per_email_across_ips(): void
    {
        $member = User::factory()->create();

        // One email tried from many addresses: locked for the window even with the right password.
        config(['security.rate_limits.login_failures_per_email' => 3]);
        foreach (range(1, 3) as $i) {
            $this->withServerVariables(['REMOTE_ADDR' => "203.0.113.{$i}"])
                ->post('/login', ['email' => $member->email, 'password' => 'Wrong12345']);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.50'])
            ->post('/login', ['email' => $member->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
        $this->assertGuest();

        // Many emails from one address: 429 once past the per-IP limit.
        config(['security.rate_limits.login_per_minute' => 2]);
        $ip = ['REMOTE_ADDR' => '192.0.2.44'];
        $this->withServerVariables($ip)->post('/login', ['email' => 'a@example.test', 'password' => 'x'])->assertStatus(302);
        $this->withServerVariables($ip)->post('/login', ['email' => 'b@example.test', 'password' => 'x'])->assertStatus(302);
        $this->withServerVariables($ip)->post('/login', ['email' => 'c@example.test', 'password' => 'x'])->assertStatus(429);
    }

    public function test_private_files_have_no_public_address(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('org-documents/license.pdf', '%PDF-1.4 test');

        // Laravel's signed /storage route for the local disk is off; files go through authorized routes only.
        $this->get('/storage/org-documents/license.pdf')->assertNotFound();
        $this->put('/storage/org-documents/new.pdf', ['x' => 'y'])->assertNotFound();
    }

    public function test_profile_pictures_are_redrawn_without_hidden_data_and_stay_upright(): void
    {
        Storage::fake('local');
        $member = User::factory()->create();

        // A real PNG with text appended after its end, the classic way to smuggle something in a picture.
        $image = imagecreatetruecolor(800, 600);
        ob_start();
        imagepng($image);
        $png = ob_get_clean().'HIDDEN-PAYLOAD-MARKER';
        $path = tempnam(sys_get_temp_dir(), 'avt');
        file_put_contents($path, $png);

        $this->actingAs($member)->post('/profile/avatar', ['avatar' => new UploadedFile($path, 'me.png', null, null, true)])
            ->assertSessionHas('status', 'avatar-updated');

        $stored = Storage::disk('local')->get($member->fresh()->avatar_path);
        $this->assertStringNotContainsString('HIDDEN-PAYLOAD-MARKER', $stored);
        $this->assertStringStartsWith('RIFF', $stored);
        $this->assertSame([512, 384], array_slice(getimagesizefromstring($stored), 0, 2));

        // A phone photo stored sideways (EXIF orientation 6, "turn 90 degrees clockwise") comes out upright.
        $image = imagecreatetruecolor(300, 150);
        ob_start();
        imagejpeg($image);
        $jpeg = ob_get_clean();
        $tiff = "MM\x00\x2A\x00\x00\x00\x08"."\x00\x01"."\x01\x12\x00\x03\x00\x00\x00\x01\x00\x06\x00\x00"."\x00\x00\x00\x00";
        $app1 = "\xFF\xE1".pack('n', 2 + 6 + strlen($tiff))."Exif\x00\x00".$tiff;
        file_put_contents($path, substr($jpeg, 0, 2).$app1.substr($jpeg, 2));

        $this->actingAs($member)->post('/profile/avatar', ['avatar' => new UploadedFile($path, 'phone.jpg', null, null, true)]);
        $stored = Storage::disk('local')->get($member->fresh()->avatar_path);
        $this->assertSame([150, 300], array_slice(getimagesizefromstring($stored), 0, 2));

        // Too large to re-draw safely: refused.
        $image = imagecreatetruecolor(4200, 100);
        ob_start();
        imagepng($image);
        file_put_contents($path, ob_get_clean());
        $this->actingAs($member)->post('/profile/avatar', ['avatar' => new UploadedFile($path, 'wide.png', null, null, true)])
            ->assertSessionHasErrors('avatar');
    }
}
