<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fixes from the WCAG 2.1 AA scan of 1 Dec 2026 (axe-core 4.10.2 over 70 page views, plus keyboard checks),
 * kept here so they stay fixed. Colour contrast is checked by the scan itself, not here.
 */
class AccessibilityTest extends TestCase
{
    use RefreshDatabase;

    private const SKIP = 'Skip to main content';

    public function test_public_and_signed_in_pages_start_with_a_skip_link_to_the_main_content(): void
    {
        foreach (['/', '/about', '/faq', '/find-drive', '/app', '/privacy', '/terms'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringContainsString('href="#main"', $html, $path);
            $this->assertStringContainsString(self::SKIP, $html, $path);
            $this->assertMatchesRegularExpression('/<main[^>]*\bid="main"/', $html, $path);
        }

        $member = User::factory()->create();
        $org = Organization::create(['user_id' => User::factory()->create()->id, 'org_name' => 'Test Bank', 'org_type' => 'blood_bank', 'verification_status' => 'approved', 'city' => 'Panabo City']);
        $admin = User::factory()->create(['role' => 'admin']);

        foreach ([[$member, '/dashboard'], [$org->user, '/organization/dashboard'], [$admin, '/admin']] as [$user, $path]) {
            $html = $this->actingAs($user)->get($path)->assertOk()->getContent();
            $this->assertStringContainsString(self::SKIP, $html, $path);
            $this->assertMatchesRegularExpression('/<main[^>]*\bid="main"/', $html, $path);
        }
    }

    public function test_every_donor_card_field_has_a_label_tied_to_it(): void
    {
        $html = $this->actingAs(User::factory()->create())->get('/become-donor')->assertOk()->getContent();

        foreach (['dcBloodType', 'dcLastDonation', 'dcDocument'] as $id) {
            $this->assertStringContainsString('for="'.$id.'"', $html);
            $this->assertStringContainsString('id="'.$id.'"', $html);
        }
    }

    public function test_the_phone_bag_row_is_a_real_list(): void
    {
        $org = Organization::create(['user_id' => User::factory()->create()->id, 'org_name' => 'Test Bank', 'org_type' => 'blood_bank', 'verification_status' => 'approved', 'city' => 'Panabo City']);
        $html = $this->actingAs($org->user)->get('/organization/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('class="bag-row"', $html);
        $this->assertDoesNotMatchRegularExpression('/<li class="bag [^"]*"[^>]*role="img"/', $html);
    }
}
