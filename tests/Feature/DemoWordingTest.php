<?php

namespace Tests\Feature;

use App\Models\BloodRequest;
use App\Models\BloodStock;
use App\Models\BloodUnit;
use App\Models\DonorProfile;
use App\Models\LoginEvent;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Wording found wrong in the 5 Dec rehearsal of the demo: each message must say what the code does.
 */
class DemoWordingTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_page_says_the_review_result_is_emailed(): void
    {
        $org = $this->organization('pending');

        $this->actingAs($org->user)->get(route('organizations.show', $org))
            ->assertOk()
            ->assertDontSee('does not send email')
            ->assertSee('We will email you when it is reviewed');
    }

    public function test_one_bag_is_not_called_units(): void
    {
        $org = $this->organization();
        $request = $this->bloodRequest($org, ['units_needed' => 1, 'priority_confirmed' => true, 'confirmed_urgency' => 'medium']);
        $this->stock($org, 'O+', 1);

        $this->actingAs($org->user)->get(route('organization.requests.show', $request))
            ->assertOk()
            ->assertDontSee('1 bags')
            ->assertSee('1 bag of O+');

        $this->actingAs($org->user)->post(route('organization.requests.dispatch', $request))
            ->assertSessionHas('success', 'Blood request dispatched: 1 unit of O+ taken from stock.');
    }

    public function test_the_member_dashboard_says_welcome_back_only_after_an_earlier_sign_in(): void
    {
        $member = User::factory()->create(['name' => 'Maria Santos']);

        $this->actingAs($member)->get(route('dashboard'))
            ->assertSee('Welcome, Maria')
            ->assertDontSee('Welcome back');

        LoginEvent::create(['user_id' => $member->id, 'result' => LoginEvent::SUCCESS, 'tab' => 'member', 'portal' => 'member', 'device' => 'Chrome on Windows', 'ip' => '127.0.0.1', 'new_device' => false]);

        $this->actingAs($member)->get(route('dashboard'))->assertSee('Welcome back, Maria');
    }

    public function test_the_confirm_email_banner_does_not_ask_for_a_donor_card_already_sent(): void
    {
        $member = User::factory()->unverified()->create();
        $this->actingAs($member)->get(route('dashboard'))
            ->assertSee('sign up for a drive or submit a donor card');

        DonorProfile::create(['user_id' => $member->id, 'blood_type' => 'A-', 'verification_status' => 'pending', 'is_available' => true]);

        $this->actingAs($member->fresh())->get(route('dashboard'))
            ->assertSee('Until then you cannot post a request, offer to help or sign up for a drive.')
            ->assertDontSee('submit a donor card');
    }

    public function test_city_fields_rewrite_a_typed_city_to_its_listed_name_in_the_browser(): void
    {
        // The sign-up review steps show the field's value, so the field itself takes the listed name on change,
        // matched the same way as PhilippinePlaces::find (checked in a browser in the rehearsal).
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('data-place-names', false)
            ->assertSee('input[list="ph-places"]', false);
    }

    private function organization(string $status = 'approved'): Organization
    {
        return Organization::create([
            'user_id' => User::factory()->create()->id,
            'org_name' => 'Test Blood Bank',
            'org_type' => 'blood_bank',
            'verification_status' => $status,
            'city' => 'Panabo City',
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

    private function stock(Organization $org, string $bloodType, int $units): void
    {
        for ($i = 0; $i < $units; $i++) {
            BloodUnit::create([
                'organization_id' => $org->id,
                'blood_type' => $bloodType,
                'source' => 'walk_in',
                'expires_at' => now()->addDays(30)->toDateString(),
                'status' => 'available',
            ]);
        }

        BloodStock::create(['organization_id' => $org->id, 'blood_type' => $bloodType, 'units_available' => $units]);
    }
}
