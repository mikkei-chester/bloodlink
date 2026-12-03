<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The three cards under the home page's hero (added 2026-12-03): one per kind of visitor,
 * matching the three portals.
 */
class LandingDoorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_sees_one_card_per_kind_of_visitor(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Where would you like to start?', $html);
        $this->assertStringContainsString('I want to give blood', $html);
        $this->assertStringContainsString('I need blood for a patient', $html);
        $this->assertStringContainsString('hospital or blood bank', $html);

        // Each card links to its next step and to the FAQ answer that explains it
        $this->assertStringContainsString('href="'.route('find-drive').'"', $html);
        $this->assertStringContainsString('href="'.route('register').'"', $html);
        $this->assertStringContainsString(route('faq').'#eligible', $html);
        $this->assertStringContainsString(route('faq').'#request', $html);
        $this->assertStringContainsString(route('faq').'#join', $html);
    }

    public function test_the_faq_answers_the_cards_link_to_exist(): void
    {
        $html = $this->get(route('faq'))->assertOk()->getContent();

        foreach (['eligible', 'request', 'join'] as $anchor) {
            $this->assertStringContainsString('id="'.$anchor.'"', $html);
        }
    }

    public function test_a_signed_in_member_goes_straight_to_request_blood(): void
    {
        $member = User::factory()->create(['role' => 'requester']);

        $this->actingAs($member)->get('/')
            ->assertOk()
            ->assertSee('href="'.route('ui.request-donation').'"', false);
    }
}
