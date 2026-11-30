<?php

namespace Tests\Feature;

use App\Http\Controllers\Organization\BloodRequestController;
use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\BloodStock;
use App\Models\BloodUnit;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\RequesterReceivedElsewhere;
use App\Support\DemandForecast;
use App\Support\Stock\DispatchBloodRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * One need sent to several blood banks, closing a request safely, and the requester cancelling one.
 * A request still goes to exactly one blood bank; nothing here blocks or auto-closes a duplicate.
 */
class DuplicateRequestTest extends TestCase
{
    use RefreshDatabase;

    private function bank(string $name, int $bags = 2): Organization
    {
        $org = Organization::create([
            'user_id' => User::factory()->create()->id,
            'org_name' => $name,
            'org_type' => 'blood_bank',
            'verification_status' => 'approved',
            'city' => 'Panabo City',
        ]);

        for ($i = 0; $i < $bags; $i++) {
            BloodUnit::create(['organization_id' => $org->id, 'blood_type' => 'O+', 'source' => 'walk_in',
                'expires_at' => now()->addDays(30)->toDateString(), 'status' => 'available']);
        }
        BloodStock::create(['organization_id' => $org->id, 'blood_type' => 'O+', 'units_available' => $bags]);

        return $org;
    }

    private function ask(Organization $org, User $requester, array $attributes = []): BloodRequest
    {
        return BloodRequest::create($attributes + [
            'requester_id' => $requester->id, 'organization_id' => $org->id,
            'blood_type_needed' => 'O+', 'units_needed' => 2, 'hospital_location' => 'Rivera Hospital',
            'city' => 'Panabo City', 'status' => 'open', 'priority_confirmed' => true, 'confirmed_urgency' => 'medium',
        ]);
    }

    private function release(Organization $org, BloodRequest $request): string
    {
        $this->actingAs($org->user);

        return app(DispatchBloodRequest::class)->handle($org, $request, $org->user)->outcome;
    }

    private function titles(User $user): string
    {
        return $user->notifications()->get()->map(fn ($n) => $n->data['title'].' '.($n->data['subtitle'] ?? ''))->implode(' | ');
    }

    // ---- Closing a request while someone else acts on it ----

    public function test_marking_expired_cannot_overwrite_a_release_that_happened_meanwhile(): void
    {
        $requester = User::factory()->create();
        $org = $this->bank('Abella Blood Bank');
        $request = $this->ask($org, $requester);
        $readBeforeTheRelease = BloodRequest::find($request->id);

        $this->release($org, $request);
        app(BloodRequestController::class)->expireRequest($readBeforeTheRelease);

        $this->assertSame('fulfilled', $request->fresh()->status);
        $this->assertStringNotContainsString('expired', $this->titles($requester));
        $this->assertSame(0, AuditLog::where('action', 'Request Expired')->count());
    }

    // ---- Cancelling ----

    public function test_a_requester_can_cancel_an_open_request_and_the_blood_bank_is_told(): void
    {
        $requester = User::factory()->create();
        $org = $this->bank('Abella Blood Bank');
        $request = $this->ask($org, $requester);

        $this->actingAs($requester)->post(route('requests.cancel', $request))->assertSessionHas('success');

        $this->assertSame('cancelled', $request->fresh()->status);
        $this->assertSame(1, AuditLog::where('action', 'Request Cancelled')->count());
        $this->assertStringContainsString("Request #{$request->id} was cancelled", $this->titles($org->user));
        $this->actingAs($org->user)->get(route('organization.notifications.index'))
            ->assertOk()->assertSee(route('organization.requests.show', $request), false);
    }

    public function test_only_the_requester_can_cancel_a_request(): void
    {
        $request = $this->ask($this->bank('Abella Blood Bank'), User::factory()->create());

        $this->actingAs(User::factory()->create())->post(route('requests.cancel', $request))->assertForbidden();

        $this->assertSame('open', $request->fresh()->status);
    }

    public function test_a_released_request_cannot_be_cancelled(): void
    {
        $requester = User::factory()->create();
        $org = $this->bank('Abella Blood Bank');
        $request = $this->ask($org, $requester);
        $this->release($org, $request);

        $this->actingAs($requester)->post(route('requests.cancel', $request))->assertSessionHas('error');

        $this->assertSame('fulfilled', $request->fresh()->status);
    }

    public function test_no_bags_go_to_a_cancelled_request_and_it_stays_cancelled(): void
    {
        $requester = User::factory()->create();
        $org = $this->bank('Abella Blood Bank');
        $request = $this->ask($org, $requester, ['expires_at' => now()->subDays(3)->toDateString()]);
        $this->actingAs($requester)->post(route('requests.cancel', $request));

        $this->actingAs($org->user)->post(route('organization.requests.dispatch', $request))->assertSessionHas('error');
        $this->actingAs($org->user)->post(route('organization.requests.expire', $request))->assertSessionHas('error');
        $this->artisan('bloodlink:expire-requests')->assertSuccessful();

        $this->assertSame('cancelled', $request->fresh()->status);
        $this->assertSame(2, BloodUnit::where('organization_id', $org->id)->where('status', 'available')->count());
    }

    public function test_a_cancelled_request_is_shown_as_cancelled_on_every_portal(): void
    {
        $requester = User::factory()->create();
        $org = $this->bank('Abella Blood Bank');
        $request = $this->ask($org, $requester, ['priority_confirmed' => false, 'confirmed_urgency' => null]);
        $this->actingAs($requester)->post(route('requests.cancel', $request));

        $this->actingAs($requester)->get(route('ui.my-requests'))->assertOk()->assertSee('Cancelled')->assertSee('You cancelled this request.');
        $this->actingAs($requester)->get(route('dashboard'))->assertOk();

        $this->actingAs($org->user)->get(route('organization.requests.index', ['status' => 'cancelled']))
            ->assertOk()->assertSee('Cancelled')->assertDontSee(route('organization.requests.priority', $request), false);
        $this->actingAs($org->user)->get(route('organization.requests.show', $request))->assertOk()->assertSee('Cancelled');
        $this->actingAs($org->user)->getJson(route('organization.requests.search', ['q' => $request->id]))
            ->assertJsonPath('0.status_label', 'Cancelled')->assertJsonPath('0.closed', true);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.requests.index', ['status' => 'cancelled']))->assertOk()->assertSee('#'.$request->id);
        $this->actingAs($admin)->get(route('admin.requests.show', $request))->assertOk()->assertSee('Cancelled');
    }

    public function test_a_cancelled_request_does_not_count_as_demand(): void
    {
        $org = $this->bank('Abella Blood Bank');
        $this->ask($org, User::factory()->create(), ['units_needed' => 3]);
        $this->ask($org, User::factory()->create(), ['units_needed' => 5, 'status' => 'cancelled']);

        $month = DemandForecast::all($org)['month'];

        // The last period is the running month: only the 3 bags still wanted.
        $this->assertSame(3, collect($month['totals'])->last());
    }

    // ---- The same need at several blood banks ----

    public function test_a_release_tells_the_other_blood_banks_without_naming_who_released(): void
    {
        $requester = User::factory()->create();
        [$abella, $aguilar, $gabaes] = [$this->bank('Abella Blood Bank'), $this->bank('Aguilar Blood Bank'), $this->bank('Gabaes Blood Bank')];
        $first = $this->ask($abella, $requester);
        $second = $this->ask($aguilar, $requester);
        $otherType = $this->ask($gabaes, $requester, ['blood_type_needed' => 'A+']);
        $someoneElse = $this->ask($gabaes, User::factory()->create());

        $this->release($abella, $first);

        $this->assertStringContainsString("request #{$second->id} has received O+ blood on another request", $this->titles($aguilar->user));
        $this->assertStringNotContainsString('Abella', $this->titles($aguilar->user));
        // (Banks also get ordinary low-stock alerts, so count only this notice.)
        $this->assertSame(1, $aguilar->user->notifications()->where('type', RequesterReceivedElsewhere::class)->count());
        $this->assertSame(0, $gabaes->user->notifications()->where('type', RequesterReceivedElsewhere::class)->count());
        $this->assertSame(0, $abella->user->notifications()->where('type', RequesterReceivedElsewhere::class)->count());
        // Nothing is closed for them.
        $this->assertSame(['open', 'open', 'open'], [$second->fresh()->status, $otherType->fresh()->status, $someoneElse->fresh()->status]);
        $this->assertStringContainsString('1 other open O+ request', $this->titles($requester));
    }

    public function test_the_other_blood_bank_sees_a_warning_before_releasing(): void
    {
        $requester = User::factory()->create();
        [$abella, $aguilar] = [$this->bank('Abella Blood Bank'), $this->bank('Aguilar Blood Bank')];
        $first = $this->ask($abella, $requester);
        $second = $this->ask($aguilar, $requester);
        $warning = 'received O+ blood on another request';

        $this->actingAs($aguilar->user)->get(route('organization.requests.show', $second))->assertOk()->assertDontSee($warning);

        $this->release($abella, $first);

        $this->actingAs($aguilar->user)->get(route('organization.requests.show', $second))
            ->assertOk()->assertSee($warning)->assertDontSee('Abella')->assertSee('data-confirm', false);
        $this->actingAs($aguilar->user)->get(route('organization.requests.index'))->assertOk()->assertSee('Check before releasing');
    }

    public function test_an_earlier_release_does_not_flag_a_later_request(): void
    {
        $requester = User::factory()->create();
        [$abella, $aguilar] = [$this->bank('Abella Blood Bank'), $this->bank('Aguilar Blood Bank')];
        $this->release($abella, $this->ask($abella, $requester));

        $this->travel(2)->days();
        $new = $this->ask($aguilar, $requester);

        $this->assertNull($new->receivedElsewhereAt());
        $this->actingAs($aguilar->user)->get(route('organization.requests.show', $new))->assertDontSee('on another request');
    }

    public function test_my_requests_asks_about_the_requests_still_open_after_a_release(): void
    {
        $requester = User::factory()->create();
        [$abella, $aguilar] = [$this->bank('Abella Blood Bank'), $this->bank('Aguilar Blood Bank')];
        $first = $this->ask($abella, $requester);
        $second = $this->ask($aguilar, $requester);

        $this->actingAs($requester)->get(route('ui.my-requests'))->assertDontSee('Do you still need');

        $this->release($abella, $first);

        $this->actingAs($requester)->get(route('ui.my-requests'))->assertOk()
            ->assertSee('Do you still need')
            ->assertSee(route('requests.cancel', $second), false);
    }

    public function test_the_request_form_knows_the_members_own_open_requests(): void
    {
        $requester = User::factory()->create();
        $org = $this->bank('Abella Blood Bank');
        $open = $this->ask($org, $requester);
        $this->ask($org, $requester, ['status' => 'fulfilled']);
        $this->ask($org, $requester, ['status' => 'cancelled']);
        $this->ask($org, User::factory()->create());

        $response = $this->actingAs($requester)->get(route('ui.request-donation'))->assertOk()
            ->assertSee('You already have an open request');

        $this->assertSame([$open->id], collect($response->viewData('openRequests'))->pluck('id')->all());
    }
}
