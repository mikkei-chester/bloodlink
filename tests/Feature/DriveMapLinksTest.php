<?php

namespace Tests\Feature;

use App\Models\DonationDrive;
use App\Models\Organization;
use App\Models\User;
use App\Support\MapLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriveMapLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_links_are_google_maps_urls_that_need_no_key(): void
    {
        $links = MapLinks::for(7.3015, 125.6831);

        $this->assertSame('https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=7.3015%2C125.6831', $links['street_view']);
        $this->assertSame('https://www.google.com/maps/search/?api=1&query=7.3015%2C125.6831', $links['map']);
        $this->assertStringNotContainsString('key=', $links['street_view'].$links['map']);
        $this->assertNull(MapLinks::for(null, 125.6831));
    }

    public function test_a_drive_page_links_to_street_view_only_for_a_real_place(): void
    {
        $member = User::factory()->create();
        $org = Organization::create([
            'user_id' => User::factory()->create()->id,
            'org_name' => 'Test Blood Bank',
            'org_type' => 'blood_bank',
            'verification_status' => 'approved',
            'city' => 'Panabo City',
        ]);
        $drive = DonationDrive::create([
            'organization_id' => $org->id, 'title' => 'Plaza Drive', 'city' => 'Panabo City',
            'date' => now()->localDate()->addDays(3)->toDateString(), 'status' => 'upcoming',
        ]);

        // Neither the drive nor its organization has a pin: the page's map falls back to a made-up centre,
        // which must never be offered as the drive's street.
        $this->actingAs($member)->get(route('ui.donationDriveDetails', $drive))->assertOk()
            ->assertDontSee('id="driveMapLinks"', false)
            ->assertDontSee('map_action=pano', false);

        // The organization's pin stands in for a drive without its own.
        $org->update(['latitude' => 7.3, 'longitude' => 125.68]);
        $this->actingAs($member)->get(route('ui.donationDriveDetails', $drive))->assertOk()
            ->assertSee('viewpoint=7.3%2C125.68', false);

        // The drive's own pin wins, and the link opens in a new tab.
        $drive->update(['latitude' => 7.3015, 'longitude' => 125.6831]);
        $html = $this->actingAs($member)->get(route('ui.donationDriveDetails', $drive))->assertOk()->getContent();
        $this->assertStringContainsString('href="https://www.google.com/maps/@?api=1&amp;map_action=pano&amp;viewpoint=7.3015%2C125.6831" class="fddd-cal-btn" target="_blank" rel="noopener"', $html);
        $this->assertStringContainsString('https://www.google.com/maps/search/?api=1&amp;query=7.3015%2C125.6831', $html);
    }
}
