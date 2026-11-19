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

    public function test_a_guest_is_sent_to_sign_in(): void
    {
        $this->get('/start?source=pwa')->assertRedirect(route('login'));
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
        // Public site: its navbar red.
        $this->get('/')->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee('<meta name="theme-color" content="#A6322F">', false);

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
            ->assertSee('rel="manifest"', false);
    }
}
