<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The installable app (Phase 1 of the PWA plan): the manifest, its icons, the head tags on every
 * layout, and /start, where the installed app opens.
 */
class PwaTest extends TestCase
{
    use RefreshDatabase;

    private function manifest(): array
    {
        return json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_the_manifest_opens_at_start_and_its_icons_exist(): void
    {
        $manifest = $this->manifest();

        $this->assertSame('BloodLink', $manifest['name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/', $manifest['scope']);
        $this->assertStringStartsWith('/start', $manifest['start_url']);

        $purposes = [];
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
            $purposes[$icon['purpose'] ?? 'any'][] = $icon['sizes'];

            if ($icon['type'] === 'image/png') {
                [$width, $height] = getimagesize(public_path(ltrim($icon['src'], '/')));
                $this->assertSame($icon['sizes'], "{$width}x{$height}", $icon['src']);
            }
        }

        // Chrome needs a 192 and a 512 to offer installation; Android needs a maskable one for its shapes.
        $this->assertContains('192x192', $purposes['any']);
        $this->assertContains('512x512', $purposes['any']);
        $this->assertContains('512x512', $purposes['maskable']);
        $this->assertFileExists(public_path('apple-touch-icon.png'));
    }

    public function test_a_guest_sees_the_welcome_screen_with_three_ways_in(): void
    {
        // Every time, not only the first: a returning guest still has Sign in one tap away.
        foreach (['/start?source=pwa', '/start'] as $address) {
            $this->get($address)->assertOk()
                ->assertSee('href="'.route('login').'"', false)
                ->assertSee('href="'.route('register').'"', false)
                ->assertSee('href="'.route('auth.registerOrganization').'"', false)
                ->assertSee('href="'.route('find-drive').'"', false)
                ->assertSee('Sign in')
                ->assertSee('rel="manifest"', false);
        }
    }

    public function test_the_welcome_screen_stays_a_plain_page_with_nothing_cached_or_inline(): void
    {
        $page = $this->get('/start')->assertOk()->getContent();

        // CSP: no inline handlers or scripts of its own, and no javascript: links.
        $this->assertStringNotContainsString('onclick=', $page);
        $this->assertStringNotContainsString('javascript:', $page);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\bsrc=)(?![^>]*nonce=)/i', $page);

        // The service worker never saves pages, so /start must not appear in what it caches.
        $this->assertStringNotContainsString("'/start'", file_get_contents(public_path('sw.js')));
        $this->assertFileExists(public_path('css/start.css'));
    }

    public function test_sign_in_and_sign_up_pages_lead_back_to_the_welcome_screen_in_the_app(): void
    {
        $back = 'class="auth-app-back"';

        foreach (['login', 'register', 'auth.registerOrganization'] as $name) {
            $this->get(route($name))->assertOk()
                ->assertSee('href="'.route('start').'" '.$back, false);
        }

        // Shown only in the installed app: hidden everywhere else.
        $css = file_get_contents(public_path('css/landingPage.css'));
        $this->assertMatchesRegularExpression('/\.auth-app-back\s*\{\s*display:\s*none;/', $css);
        $this->assertMatchesRegularExpression('/@media \(display-mode: standalone\)\s*\{\s*\.auth-app-back\s*\{\s*display:\s*inline-flex/', $css);
    }

    public function test_signing_out_of_the_installed_app_returns_to_the_welcome_screen(): void
    {
        // The installed app marks its logout forms with app=1 (partials.pwa-head); the website does not.
        $this->actingAs(User::factory()->create())->post('/logout', ['app' => '1'])
            ->assertRedirect(route('start'))
            ->assertHeader('Clear-Site-Data', '"cache"');
        $this->assertGuest();

        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/');
    }

    public function test_the_installed_app_ticks_remember_me_but_only_there_and_only_on_a_fresh_form(): void
    {
        // The form offers the default; the script applies it only under display-mode: standalone.
        $this->get(route('login'))->assertOk()
            ->assertSee('id="login-remember"', false)
            ->assertSee('data-app-default="1"', false)
            ->assertDontSee('name="remember" checked', false);

        $head = view('partials.pwa-head')->render();
        $this->assertStringContainsString("matchMedia('(display-mode: standalone)')", $head);
        $this->assertStringContainsString('form[action$="/logout"]', $head);

        // After a failed attempt the person's own choice is kept.
        $this->from(route('login'))->post(route('login'), ['email' => 'nobody@example.com', 'password' => 'wrong'])
            ->assertRedirect(route('login'));
        $this->get(route('login'))->assertSee('data-app-default="0"', false);
    }

    public function test_each_account_type_is_sent_to_its_own_portal(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/start')->assertRedirect(route('dashboard'));

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/start')->assertRedirect(route('admin.dashboard'));

        $organization = Organization::create([
            'user_id' => User::factory()->create()->id,
            'org_name' => 'Test Blood Bank',
            'org_type' => 'blood_bank',
            'verification_status' => 'approved',
            'city' => 'Panabo City',
        ]);

        $this->actingAs($organization->user)
            ->get('/start')->assertRedirect(route('organization.dashboard'));
    }

    public function test_every_layout_links_the_manifest_with_the_right_theme_colour(): void
    {
        // Public site: its navbar's warm tint.
        $this->get('/')->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee('<meta name="theme-color" content="#FAF3F1">', false);

        // Sign-in page: dark crimson.
        $this->get(route('login'))->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee('<meta name="theme-color" content="#7A231D">', false);

        // Signed in: the person's own sidebar colour, so the status bar matches the top bar.
        $member = User::factory()->create(['sidebar_theme' => 'charcoal']);
        $this->actingAs($member)->get(route('dashboard'))->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee('<meta name="theme-color" content="#1F1B1B">', false);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.dashboard'))->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee("navigator.serviceWorker.register('/sw.js'", false);
    }

    public function test_the_offline_page_stands_alone(): void
    {
        $html = $this->get('/offline')->assertOk()->assertSee("You're offline", false)->getContent();

        // It is opened from the device's cache with no connection, so it may load nothing else.
        $this->assertDoesNotMatchRegularExpression('/<link[^>]+rel="stylesheet"/i', $html);
        $this->assertDoesNotMatchRegularExpression('/<(script|img)[^>]+src=/i', $html);
        $this->assertStringNotContainsString('@vite', $html);
        $this->assertStringNotContainsString('/build/', $html);

        // It tells "no connection" from "connected but BloodLink is not answering", and checks /up to reopen itself.
        $this->assertStringContainsString("BloodLink isn't answering", $html);
        $this->assertStringContainsString("fetch('/up'", $html);
        // Its wording follows what the service worker saw (data-reason), and only "no connection" says offline.
        $this->assertStringContainsString('data-reason="unknown"', $html);
        $this->assertStringContainsString("Can't reach BloodLink", $html);
        $this->assertStringContainsString("document.title = t", $html);
    }

    public function test_the_saved_check_in_page_holds_no_personal_data_and_is_kept_by_the_service_worker(): void
    {
        $html = $this->get('/my-check-in')->assertOk()->getContent();

        // Public, standalone, and the only file it loads is the self-hosted QR library.
        $this->assertDoesNotMatchRegularExpression('/<link[^>]+rel="stylesheet"/i', $html);
        $this->assertStringNotContainsString('/build/', $html);
        preg_match_all('/<script[^>]+src="([^"]+)"/i', $html, $scripts);
        $this->assertCount(1, $scripts[1]);
        $this->assertStringContainsString('vendor/qrcode-generator-1.4.4/qrcode.min.js', $scripts[1][0]);

        // The QR it draws points at the staff check-in page, built from the code kept on the phone.
        $this->assertSame('/organization/check-in/ABC', parse_url(route('organization.checkin', 'ABC'), PHP_URL_PATH));
        $this->assertStringContainsString("'/organization/check-in/' + saved.code", $html);

        $worker = file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString("const CHECKIN_URL = '/my-check-in'", $worker);
        $this->assertStringContainsString('/vendor/qrcode-generator-1.4.4/qrcode.min.js', $worker);
    }

    public function test_the_member_qr_saves_the_code_on_the_phone_and_signing_out_forgets_it(): void
    {
        $member = User::factory()->create();
        $html = view('partials.checkin-qr', ['user' => $member])->render();

        $this->assertStringContainsString('data-checkin-code="'.$member->fresh()->checkin_code.'"', $html);
        $this->assertStringContainsString(route('my-checkin'), $html);
        // (The script is pushed to the layout's stack, so it is read from the file, not the rendered fragment.)
        $this->assertStringContainsString("localStorage.setItem('bl.checkin'", file_get_contents(resource_path('views/partials/checkin-qr.blade.php')));
        $this->assertStringContainsString("localStorage.removeItem('bl.checkin')", file_get_contents(resource_path('js/app.js')));
        $this->actingAs($member)->get('/privacy')->assertOk()->assertSee('check-in code');
    }

    public function test_the_service_worker_never_caches_pages(): void
    {
        $worker = file_get_contents(public_path('sw.js'));

        // Pages go to the network and fall back only to the offline page.
        $this->assertStringContainsString("request.mode === 'navigate'", $worker);
        $this->assertStringContainsString('pageOrOffline(request, url)', $worker);
        $this->assertStringContainsString('caches.match(OFFLINE_URL, { cacheName: SHELL })', $worker);
        // It tells the offline page why it was shown, so the page does not say "offline" for a server that is down.
        $this->assertStringContainsString("offlinePage(url, 'server')", $worker);
        $this->assertStringContainsString('data-reason="unknown"', $worker);
        $this->assertStringContainsString('530', $worker);
        // A proxy or tunnel answering for a server that is down gets the offline page too, not its own error page.
        $this->assertStringContainsString('const SERVER_DOWN = [502, 503, 504', $worker);
        $this->assertStringContainsString("const OFFLINE_URL = '/offline'", $worker);

        // Writes are never intercepted, and nothing private is in the cached paths.
        $this->assertStringContainsString("if (request.method !== 'GET') return;", $worker);
        foreach (['/avatars', '/organization', '/admin', '/storage', 'export'] as $private) {
            $this->assertStringNotContainsString("startsWith('{$private}", $worker);
        }
    }

    public function test_account_settings_offers_to_install_the_app(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('id="installApp"', false)
            ->assertSee('Install BloodLink')
            ->assertSee('Add to Home Screen');
    }

    public function test_the_get_the_app_page_gives_the_link_and_the_steps(): void
    {
        $this->get('/app')->assertOk()
            ->assertSee(url('/app'))
            ->assertSee('data-app-qr="'.url('/app').'"', false)
            ->assertSee('data-install-button', false)
            ->assertSee('Add to Home Screen')
            ->assertSee('vendor/qrcode-generator-1.4.4/qrcode.min.js', false);
    }

    public function test_every_portal_links_to_the_app(): void
    {
        // Public site: navbar and footer.
        $this->get('/')->assertOk()->assertSee('href="'.route('app').'"', false);

        // Signed in: the account menu opens the install panel in Account Settings.
        $menuLink = 'href="'.route('profile.edit').'#installApp"';

        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk()
            ->assertSee($menuLink, false);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.dashboard'))->assertOk()
            ->assertSee($menuLink, false);

        $organization = Organization::create([
            'user_id' => User::factory()->create()->id,
            'org_name' => 'Test Blood Bank',
            'org_type' => 'blood_bank',
            'verification_status' => 'approved',
            'city' => 'Panabo City',
        ]);
        $this->actingAs($organization->user)->get(route('organization.dashboard'))->assertOk()
            ->assertSee($menuLink, false);
    }

    public function test_each_portal_has_a_phone_tab_bar_with_its_own_places_and_counts(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member)->get(route('ui.findDonationDrive'))->assertOk()
            ->assertSee('class="app-tabbar', false)
            ->assertSeeInOrder(['Home', 'Drives', 'Help', 'Request', 'More'])
            // the current tab is marked for screen readers
            ->assertSee('href="'.route('ui.findDonationDrive').'" class="app-tab active"', false)
            ->assertSee('aria-current="page"', false)
            // "More" opens the full menu
            ->assertSee('data-bs-target="#appSidebar"', false);

        $organization = Organization::create([
            'user_id' => User::factory()->create()->id,
            'org_name' => 'Test Blood Bank',
            'org_type' => 'blood_bank',
            'verification_status' => 'approved',
            'city' => 'Panabo City',
        ]);
        $this->actingAs($organization->user)->get(route('organization.dashboard'))->assertOk()
            ->assertSee('href="'.route('organization.requests.index').'" class="app-tab', false)
            ->assertSee('href="'.route('organization.stock.index').'" class="app-tab', false);

        Organization::create([
            'user_id' => User::factory()->create()->id,
            'org_name' => 'Waiting Hospital',
            'org_type' => 'hospital',
            'verification_status' => 'pending',
            'city' => 'Panabo City',
        ]);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.dashboard'))->assertOk()
            ->assertSee('href="'.route('admin.organizations.index').'" class="app-tab', false)
            ->assertSee('<span class="app-tab-badge" aria-hidden="true">1</span>', false)
            ->assertSee('1 waiting');
    }

    public function test_inner_pages_offer_a_way_back_and_the_app_explains_itself(): void
    {
        $member = User::factory()->create();

        // Home has no Back button; an inner page does, leading home when there is no history.
        $this->actingAs($member)->get(route('dashboard'))->assertOk()
            ->assertDontSee('data-app-back', false)
            ->assertSee('id="appWelcome"', false)
            ->assertSee('data-app-welcome-open', false);

        $this->actingAs($member)->get(route('ui.my-requests'))->assertOk()
            ->assertSee('href="'.route('dashboard').'" class="app-topbar-btn" data-app-back', false)
            // the phone menu says what each place is for
            ->assertSee('class="nav-hint"', false);
    }

    public function test_phone_form_fields_are_large_enough_that_iphones_do_not_zoom_in(): void
    {
        $this->assertMatchesRegularExpression('/select, textarea\) \{ font-size: 16px; \}/', file_get_contents(resource_path('css/app.scss')));
    }

    public function test_signed_in_pages_reach_the_screen_edges_on_notched_phones(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk()
            ->assertSee('viewport-fit=cover', false);

        // The safe-area padding that makes that safe lives in app.scss.
        $this->assertStringContainsString('env(safe-area-inset-top)', file_get_contents(resource_path('css/app.scss')));
    }

    public function test_no_page_loads_files_from_an_outside_content_network(): void
    {
        // Phase 2b: icons, fonts, charts, maps code, Bootstrap and the QR library live in public/vendor.
        // Map tiles still come from OpenStreetMap; that is data, not a library.
        $outside = '/https:\/\/(unpkg\.com|cdn\.jsdelivr\.net|cdnjs\.cloudflare\.com|fonts\.googleapis\.com|fonts\.gstatic\.com)/';
        $vendor = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $file) {
            if (! $file->isFile()) {
                continue;
            }

            $source = file_get_contents($file->getPathname());
            $this->assertDoesNotMatchRegularExpression($outside, $source, $file->getPathname());

            preg_match_all("/asset\\('(vendor\\/[^']+)'\\)/", $source, $matches);
            array_push($vendor, ...$matches[1]);
        }

        $this->assertNotEmpty($vendor);
        foreach (array_unique($vendor) as $path) {
            $this->assertFileExists(public_path($path));
        }
    }

    public function test_signing_out_clears_the_browsers_saved_pages(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect('/')
            ->assertHeader('Clear-Site-Data', '"cache"');
    }
}
