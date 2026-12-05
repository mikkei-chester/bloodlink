<?php

namespace Tests\Feature;

use App\Models\DonorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonorCardFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_form_opens_inside_the_member_portal(): void
    {
        $this->actingAs(User::factory()->create())->get(route('donors.create'))->assertOk()
            ->assertSee('id="appSidebar"', false)
            ->assertSee('What happens next');
    }

    public function test_a_member_with_a_pending_or_approved_card_is_sent_to_it(): void
    {
        foreach (['pending', 'approved'] as $status) {
            $member = User::factory()->create();
            $card = DonorProfile::create(['user_id' => $member->id, 'blood_type' => 'O+', 'verification_status' => $status]);

            $this->actingAs($member)->get(route('donors.create'))->assertRedirect(route('donors.show', $card));
        }
    }

    public function test_a_rejected_card_shows_why_and_keeps_the_blood_type(): void
    {
        $member = User::factory()->create();
        DonorProfile::create(['user_id' => $member->id, 'blood_type' => 'AB-', 'verification_status' => 'rejected', 'rejection_note' => 'Unreadable photo']);

        $this->actingAs($member)->get(route('donors.create'))->assertOk()
            ->assertSee('Send a new donor card')
            ->assertSee('Unreadable photo')
            ->assertSee('<option value="AB-" selected', false);
    }
}
