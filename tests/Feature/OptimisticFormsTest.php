<?php

namespace Tests\Feature;

use App\Models\DonationDrive;
use App\Models\DonorProfile;
use App\Models\DriveSignup;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The small switches that update the page before the server answers (data-optimistic): the donor
 * "available" toggle and drive sign-up / cancel. The server still decides; these tests cover what it
 * answers when the page asks for JSON, and that the pages carry what the script needs. A plain form
 * post keeps working (BloodLinkWorkflowTest).
 */
class OptimisticFormsTest extends TestCase
{
    use RefreshDatabase;

    private function drive(array $attributes = []): DonationDrive
    {
        $org = Organization::create([
            'user_id' => User::factory()->create()->id,
            'org_name' => 'Test Blood Bank',
            'org_type' => 'blood_bank',
            'verification_status' => 'approved',
            'city' => 'Panabo City',
        ]);

        return DonationDrive::create($attributes + [
            'organization_id' => $org->id,
            'title' => 'Barangay Drive',
            'city' => 'Panabo City',
            'date' => now()->localDate()->addDays(3)->toDateString(),
            'start_time' => '08:00:00',
            'status' => 'upcoming',
        ]);
    }

    private function donorCard(): array
    {
        $user = User::factory()->create();
        $card = DonorProfile::create(['user_id' => $user->id, 'blood_type' => 'O+', 'verification_status' => 'approved', 'is_available' => true]);

        return [$user, $card];
    }

    public function test_the_availability_switch_answers_json_and_a_plain_post_still_redirects(): void
    {
        [$user, $card] = $this->donorCard();

        $this->actingAs($user)->postJson(route('donors.availability', $card), ['is_available' => 0])
            ->assertOk()
            ->assertJson(['ok' => true, 'is_available' => false])
            ->assertJsonStructure(['message']);
        $this->assertFalse($card->fresh()->is_available);

        $this->actingAs($user)->post(route('donors.availability', $card), ['is_available' => 1])
            ->assertRedirect(route('donors.show', $card));
        $this->assertTrue($card->fresh()->is_available);
    }

    public function test_a_refused_availability_change_is_reported_so_the_page_can_undo_it(): void
    {
        [$user, $card] = $this->donorCard();
        $other = User::factory()->create();

        // Not their card: refused, and nothing changed.
        $this->actingAs($other)->postJson(route('donors.availability', $card), ['is_available' => 0])->assertForbidden();
        // A value that is not a yes or a no: refused with a message.
        $this->actingAs($user)->postJson(route('donors.availability', $card), ['is_available' => 'maybe'])
            ->assertStatus(422)->assertJsonStructure(['message']);

        $this->assertTrue($card->fresh()->is_available);
    }

    public function test_the_donor_card_carries_both_wordings_for_the_switch(): void
    {
        [$user, $card] = $this->donorCard();

        $this->actingAs($user)->get(route('donors.show', $card))->assertOk()
            ->assertSee('data-optimistic', false)
            ->assertSee('Available to donate')
            ->assertSee('Pause for now')
            // the other state's words, for the page script to switch to
            ->assertSee('Not available to donate')
            ->assertSee('I can donate again');
    }

    public function test_signing_up_and_cancelling_answer_json_with_the_new_count(): void
    {
        $drive = $this->drive();
        $member = User::factory()->create();

        $this->actingAs($member)->postJson("/drives/{$drive->id}/signup")
            ->assertOk()
            ->assertJson(['ok' => true, 'signed_up' => true, 'signup_count' => 1])
            // the page reloads after a new sign-up, so the server keeps its message for that page
            ->assertSessionHas('success');
        $this->assertDatabaseHas('drive_signups', ['drive_id' => $drive->id, 'user_id' => $member->id, 'status' => 'signed_up']);

        $this->actingAs($member)->deleteJson("/drives/{$drive->id}/signup")
            ->assertOk()
            ->assertJson(['ok' => true, 'signed_up' => false, 'signup_count' => 0]);
        $this->assertDatabaseHas('drive_signups', ['user_id' => $member->id, 'status' => 'cancelled']);
    }

    public function test_a_refused_sign_up_says_so_in_json_and_changes_nothing(): void
    {
        $full = $this->drive(['max_signups' => 1]);
        DriveSignup::create(['drive_id' => $full->id, 'user_id' => User::factory()->create()->id, 'status' => 'signed_up']);
        $started = $this->drive(['date' => now()->localDate()->toDateString(), 'start_time' => '00:00:00', 'status' => 'ongoing']);
        $late = User::factory()->create();

        $this->actingAs($late)->postJson("/drives/{$full->id}/signup")
            ->assertStatus(422)->assertJson(['ok' => false, 'message' => 'This drive has no places left.']);
        $this->actingAs($late)->postJson("/drives/{$started->id}/signup")
            ->assertStatus(422)->assertJson(['ok' => false]);
        // Cancelling something that was never signed up for is refused too.
        $this->actingAs($late)->deleteJson("/drives/{$full->id}/signup")
            ->assertStatus(422)->assertJson(['ok' => false]);

        $this->assertDatabaseCount('drive_signups', 1);
    }

    public function test_the_drive_page_is_one_form_that_flips_between_sign_up_and_cancel(): void
    {
        $drive = $this->drive();
        $member = User::factory()->create();

        $page = $this->actingAs($member)->get("/drives/{$drive->id}")->assertOk();
        $page->assertSee('id="driveForm"', false)->assertSee('data-optimistic', false)
            ->assertSee('data-signed-up="0"', false)->assertSee('Sign up');

        DriveSignup::create(['drive_id' => $drive->id, 'user_id' => $member->id, 'status' => 'signed_up']);

        $this->actingAs($member)->get("/drives/{$drive->id}")->assertOk()
            ->assertSee('data-signed-up="1"', false)->assertSee('Cancel sign-up')->assertSee('id="driveQr"', false);
    }

    public function test_a_full_drive_offers_no_form_to_a_member_who_is_not_signed_up(): void
    {
        $full = $this->drive(['max_signups' => 1]);
        DriveSignup::create(['drive_id' => $full->id, 'user_id' => User::factory()->create()->id, 'status' => 'signed_up']);

        $this->actingAs(User::factory()->create())->get("/drives/{$full->id}")->assertOk()
            ->assertSee('No places left')
            ->assertDontSee('id="driveForm"', false);
    }
}
