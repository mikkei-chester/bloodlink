<?php

namespace Tests\Feature;

use App\Models\DonationDrive;
use App\Models\DonorProfile;
use App\Models\Organization;
use App\Models\User;
use App\Support\DonorAlerts;
use App\Support\PhilippinePlaces;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * City fields pick from the Philippine cities and municipalities list (App\Support\PhilippinePlaces), so a
 * donor and a blood bank in the same city are written the same way and donor alerts reach them.
 */
class CityListTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_typed_city_is_found_under_the_name_on_the_list(): void
    {
        foreach (['Panabo City', ' panabo city ', 'City of Panabo', 'PANABO', 'panabo  city'] as $typed) {
            $this->assertSame('Panabo City', PhilippinePlaces::find($typed), $typed);
        }

        $this->assertSame('Davao City', PhilippinePlaces::find('davao'));
        $this->assertSame('Dasmariñas City', PhilippinePlaces::find('Dasmarinas'));
        $this->assertSame('Carmen', PhilippinePlaces::find('carmen'));
    }

    public function test_places_that_are_not_on_the_list_are_not_found(): void
    {
        foreach (['Davo City', 'Atlantis', '', null, PhilippinePlaces::class] as $typed) {
            $this->assertNull(PhilippinePlaces::find($typed));
        }

        // The simulated world's city must never be one a real member can pick.
        $this->assertNull(PhilippinePlaces::find('Simulation City'));
    }

    public function test_registration_saves_the_city_under_its_listed_name(): void
    {
        $this->post('/register', $this->registration(['city' => 'city of panabo']))->assertRedirect();

        $this->assertSame('Panabo City', User::where('email', 'juan@example.test')->value('city'));
    }

    public function test_registration_refuses_a_city_that_is_not_on_the_list(): void
    {
        $this->post('/register', $this->registration(['city' => 'Davo City']))->assertSessionHasErrors('city');

        $this->assertGuest();
        $this->assertSame(0, User::where('email', 'juan@example.test')->count());

        $this->post(route('auth.registerOrganization'), ['name' => 'Rivera Blood Bank', 'city' => 'Davo City'])
            ->assertSessionHasErrors('city');
        $this->assertSame(0, Organization::count());
    }

    public function test_every_city_field_offers_the_list(): void
    {
        $org = $this->organization();
        $member = User::factory()->create(['city' => 'Panabo City']);

        $pages = [
            [null, route('register')],
            [null, route('auth.registerOrganization')],
            [$member, route('profile.edit')],
            [$member, route('ui.profile')],
            [$member, route('ui.request-donation')],
            [$org->user, route('organization.settings.edit')],
            [$org->user, route('organization.drives.create')],
        ];

        foreach ($pages as [$user, $url]) {
            $user ? $this->actingAs($user) : auth()->logout();
            $this->get($url)->assertOk()
                ->assertSee('list="ph-places"', false)
                ->assertSee('<datalist id="ph-places">', false)
                ->assertSee('<option value="Panabo City">', false);
        }
    }

    public function test_the_profile_saves_a_listed_city_and_refuses_an_unlisted_one(): void
    {
        $member = User::factory()->create(['city' => 'Panabo City']);

        $this->actingAs($member)->patch(route('profile.update'), ['name' => $member->name, 'email' => $member->email, 'city' => 'davao'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Davao City', $member->fresh()->city);

        $this->actingAs($member)->patch(route('profile.update'), ['name' => $member->name, 'email' => $member->email, 'city' => 'Somewhere Else'])
            ->assertSessionHasErrors('city');
        $this->assertSame('Davao City', $member->fresh()->city);
    }

    public function test_organization_settings_and_new_drives_save_the_listed_name(): void
    {
        $org = $this->organization();

        $this->actingAs($org->user)->patch(route('organization.settings.update'), [
            'org_name' => $org->org_name, 'phone' => '09171234567', 'representative' => 'Ana', 'position' => 'Head', 'city' => 'tagum',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Tagum City', $org->fresh()->city);

        $this->actingAs($org->user)->patch(route('organization.settings.update'), [
            'org_name' => $org->org_name, 'phone' => '09171234567', 'representative' => 'Ana', 'position' => 'Head', 'city' => 'Tagum Town',
        ])->assertSessionHasErrors('city');

        $this->actingAs($org->user)->post(route('organization.drives.store'), [
            'title' => 'Saturday drive', 'city' => 'city of panabo', 'date' => now()->localDate()->addDays(3)->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->assertSame('Panabo City', DonationDrive::where('title', 'Saturday drive')->value('city'));

        $this->actingAs($org->user)->post(route('organization.drives.store'), [
            'title' => 'Nowhere drive', 'city' => 'Nowhere', 'date' => now()->localDate()->addDays(3)->toDateString(),
        ])->assertSessionHasErrors('city');
    }

    public function test_a_blood_request_saves_the_listed_city(): void
    {
        Storage::fake('local');
        $org = $this->organization();
        $requester = User::factory()->create(['city' => 'Panabo City']);

        $send = fn (string $city) => $this->actingAs($requester)->post('/my-requests', [
            'organization_id' => $org->id,
            'blood_type_needed' => 'O+',
            'units_needed' => 1,
            'hospital_location' => 'Rivera Hospital',
            'city' => $city,
            'notes' => 'Surgery',
            'expires_at' => now()->addDays(3)->toDateString(),
            'document' => UploadedFile::fake()->create('request.pdf', 20, 'application/pdf'),
        ]);

        $send('Atlantis')->assertSessionHasErrors('city');
        $send('panabo')->assertSessionHasNoErrors();
        $this->assertSame('Panabo City', $requester->bloodRequests()->value('city'));
    }

    public function test_donors_whose_city_was_typed_another_way_before_the_list_are_still_alerted(): void
    {
        $davao = collect(['Davao', ' davao city ', 'City of Davao', 'Davao City'])->map(fn ($city) => $this->donor('O+', $city));
        $elsewhere = $this->donor('O+', 'Panabo City');

        $found = DonorAlerts::matchingDonors(['O+'], 'Davao City')->pluck('id');

        $this->assertEqualsCanonicalizing($davao->pluck('id')->all(), $found->all());
        $this->assertNotContains($elsewhere->id, $found);
    }

    private function donor(string $type, string $city): User
    {
        $user = User::factory()->create();
        $user->forceFill(['city' => $city])->save();   // written as it was before the list, unchecked
        DonorProfile::create(['user_id' => $user->id, 'blood_type' => $type, 'verification_status' => 'approved', 'is_available' => true]);

        return $user;
    }

    private function organization(): Organization
    {
        return Organization::create([
            'user_id' => User::factory()->create()->id,
            'org_name' => 'Test Blood Bank',
            'org_type' => 'blood_bank',
            'verification_status' => 'approved',
            'city' => 'Panabo City',
        ]);
    }

    private function registration(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Juan Dela Cruz',
            'email' => 'juan@example.test',
            'phone' => '0917 123 4567',
            'city' => 'Panabo City',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'terms' => '1',
        ];
    }
}
