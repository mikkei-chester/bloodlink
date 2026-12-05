<?php

namespace Tests\Feature;

use App\Models\DonationDrive;
use App\Models\Organization;
use App\Models\User;
use App\Support\MapLinks;
use App\Support\NearbyFacilities;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriveMapLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_links_are_google_maps_urls_that_need_no_key(): void
    {
        $links = MapLinks::for(7.3015, 125.6831);

        $this->assertSame('https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=7.3015%2C125.6831', $links['street_view']);
        // No origin: Google starts from the device, so a member's location never passes through BloodLink.
        $this->assertSame('https://www.google.com/maps/dir/?api=1&destination=7.3015%2C125.6831', $links['directions']);
        $this->assertStringNotContainsString('key=', $links['street_view'].$links['directions']);
        $this->assertStringNotContainsString('origin', $links['directions']);
        $this->assertNull(MapLinks::for(null, 125.6831));
    }

    public function test_a_drive_page_links_to_street_view_only_for_a_real_place(): void
    {
        $member = User::factory()->create();
        $org = $this->organization('Test Blood Bank');
        $drive = DonationDrive::create([
            'organization_id' => $org->id, 'title' => 'Plaza Drive', 'city' => 'Panabo City',
            'date' => now()->localDate()->addDays(3)->toDateString(), 'status' => 'upcoming',
        ]);

        // Neither the drive nor its organization has a pin: the page's map falls back to a made-up centre,
        // which must never be offered as the drive's street.
        $this->actingAs($member)->get(route('ui.donationDriveDetails', $drive))->assertOk()
            ->assertDontSee('id="driveMapLinks"', false)
            ->assertDontSee('map_action=pano', false)
            ->assertDontSee('id="fdddMap"', false);

        // The organization's pin stands in for a drive without its own.
        $org->update(['latitude' => 7.3, 'longitude' => 125.68]);
        $this->actingAs($member)->get(route('ui.donationDriveDetails', $drive))->assertOk()
            ->assertSee('viewpoint=7.3%2C125.68', false)
            ->assertSee('id="fdddMap"', false);

        // The drive's own pin wins, and the links open in a new tab.
        $drive->update(['latitude' => 7.3015, 'longitude' => 125.6831]);
        $html = $this->actingAs($member)->get(route('ui.donationDriveDetails', $drive))->assertOk()->getContent();
        $this->assertStringContainsString('href="https://www.google.com/maps/@?api=1&amp;map_action=pano&amp;viewpoint=7.3015%2C125.6831" class="fddd-cal-btn" target="_blank" rel="noopener"', $html);
        $this->assertStringContainsString('href="https://www.google.com/maps/dir/?api=1&amp;destination=7.3015%2C125.6831" class="fddd-cal-btn" target="_blank" rel="noopener"', $html);
    }

    public function test_request_blood_and_nearby_facilities_offer_directions(): void
    {
        $bank = $this->organization('Pinned Blood Bank', 7.3015, 125.6831);

        $this->actingAs(User::factory()->create())->get(route('ui.request-donation'))->assertOk()
            ->assertSee('href="https://www.google.com/maps/dir/?api=1&amp;destination=7.3015%2C125.6831"', false)
            ->assertSee('Directions to Pinned Blood Bank', false);

        $other = $this->organization('Other Bank', 7.07, 125.61);
        $other->bloodStock()->create(['blood_type' => 'O+', 'units_available' => 3]);

        $nearby = NearbyFacilities::nearest($bank, 'O+');
        $this->assertSame('https://www.google.com/maps/dir/?api=1&destination=7.07%2C125.61', $nearby[0]['directions']);
    }

    public function test_drive_time_uses_city_then_open_road_speed_and_stops_past_the_limit(): void
    {
        // 10 km straight = 13 km of road, all at city speed (25 km/h): 31 min, as before.
        $this->assertSame(31, NearbyFacilities::driveMinutes(10));
        // 50 km straight = 65 km of road: 15 km at 25 km/h (36 min) + 50 km at 50 km/h (60 min).
        $this->assertSame(96, NearbyFacilities::driveMinutes(50));
        $this->assertSame('1 h 35 min', NearbyFacilities::driveTime(50));
        // The case that read "387 km, about 20 h": past max_km no time is given at all.
        $this->assertNull(NearbyFacilities::driveMinutes(387));
        $this->assertNull(NearbyFacilities::driveTime(387));

        // The pages that estimate in the browser get the same settings.
        $this->get(route('find-drive'))->assertOk()->assertSee('"open_road_speed_kmh":50', false)->assertSee('"max_km":100', false);
    }

    private function organization(string $name, ?float $lat = null, ?float $lng = null): Organization
    {
        return Organization::create([
            'user_id' => User::factory()->create()->id,
            'org_name' => $name,
            'org_type' => 'blood_bank',
            'verification_status' => 'approved',
            'city' => 'Panabo City',
            'latitude' => $lat,
            'longitude' => $lng,
        ]);
    }
}
