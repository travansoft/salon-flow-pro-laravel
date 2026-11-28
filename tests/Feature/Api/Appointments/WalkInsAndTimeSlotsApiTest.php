<?php

namespace Tests\Feature\Api\Appointments;

use App\Models\Client;
use App\Models\StaffProfile;
use App\Models\TimeSlot;
use App\Models\WalkIn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SetsUpApiBookings;
use Tests\TestCase;

class WalkInsAndTimeSlotsApiTest extends TestCase
{
    use RefreshDatabase, SetsUpApiBookings;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBookingTenant();
    }

    public function test_walk_in_can_join_queue_and_appears_in_list(): void
    {
        $frontDesk = $this->apiUser('FrontDesk');

        $this->actingAsApi($frontDesk)->apiJson('POST', '/walk-ins', ['name' => 'Imran', 'phone' => '9999999999'])
            ->assertCreated()->assertJsonPath('data.status', 'waiting');

        $this->actingAsApi($frontDesk)->apiJson('GET', '/walk-ins')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Imran');
    }

    public function test_walk_in_requires_a_name(): void
    {
        $frontDesk = $this->apiUser('FrontDesk');

        $this->actingAsApi($frontDesk)->apiJson('POST', '/walk-ins', [])
            ->assertStatus(422)->assertJsonValidationErrors('name');
    }

    public function test_walk_in_can_be_assigned_to_staff(): void
    {
        $frontDesk = $this->apiUser('FrontDesk');
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);
        $walkIn = WalkIn::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->actingAsApi($frontDesk)->apiJson('PUT', "/walk-ins/{$walkIn->id}/assign", [
            'staff_profile_id' => $staff->id,
            'client_id' => $client->id,
        ])->assertOk()->assertJsonPath('data.status', 'assigned')->assertJsonPath('data.assigned_staff_name', $staff->name);

        $this->actingAsApi($frontDesk)->apiJson('GET', '/walk-ins')->assertJsonCount(0, 'data');
    }

    public function test_assign_unknown_walk_in_returns_404_and_stylist_is_forbidden(): void
    {
        $frontDesk = $this->apiUser('FrontDesk');
        $stylist = $this->apiUser('Stylist');
        $walkIn = WalkIn::factory()->create(['tenant_id' => $this->tenant->id]);

        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->actingAsApi($frontDesk)->apiJson('PUT', '/walk-ins/999999/assign', ['staff_profile_id' => $staff->id, 'client_id' => $client->id])->assertNotFound();
        $this->actingAsApi($stylist)->apiJson('PUT', "/walk-ins/{$walkIn->id}/assign", [])->assertForbidden();
        $this->actingAsApi($stylist)->apiJson('POST', '/walk-ins', ['name' => 'X'])->assertForbidden();
    }

    public function test_time_slot_crud_for_owner(): void
    {
        $owner = $this->apiUser('Owner');

        $id = $this->actingAsApi($owner)->apiJson('POST', '/appointments/time-slots', ['start_time' => '10:00', 'end_time' => '10:30'])
            ->assertCreated()->assertJsonPath('data.label', '10:00 – 10:30')->json('data.id');

        $this->actingAsApi($owner)->apiJson('PUT', "/appointments/time-slots/{$id}", ['is_active' => false])
            ->assertOk()->assertJsonPath('data.is_active', false);
        $this->actingAsApi($owner)->apiJson('GET', '/appointments/time-slots')
            ->assertOk()->assertJsonCount(1, 'data');
        $this->actingAsApi($owner)->apiJson('DELETE', "/appointments/time-slots/{$id}")->assertOk();
        $this->assertSoftDeleted('time_slots', ['id' => $id]);
    }

    public function test_time_slot_validation_rejects_end_before_start(): void
    {
        $owner = $this->apiUser('Owner');

        $this->actingAsApi($owner)->apiJson('POST', '/appointments/time-slots', ['start_time' => '11:00', 'end_time' => '10:00'])
            ->assertStatus(422)->assertJsonValidationErrors('end_time');
    }

    public function test_time_slot_unknown_returns_404(): void
    {
        $owner = $this->apiUser('Owner');

        $this->actingAsApi($owner)->apiJson('PUT', '/appointments/time-slots/999999', ['is_active' => false])->assertNotFound();
    }

    public function test_front_desk_cannot_delete_and_stylist_cannot_create_time_slots(): void
    {
        $frontDesk = $this->apiUser('FrontDesk');
        $stylist = $this->apiUser('Stylist');
        $slot = TimeSlot::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->actingAsApi($frontDesk)->apiJson('DELETE', "/appointments/time-slots/{$slot->id}")->assertForbidden();
        $this->actingAsApi($stylist)->apiJson('POST', '/appointments/time-slots', ['start_time' => '10:00', 'end_time' => '10:30'])->assertForbidden();
        $this->actingAsApi($stylist)->apiJson('GET', '/appointments/time-slots')->assertOk();
    }

    public function test_guest_gets_401(): void
    {
        $this->apiJson('GET', '/walk-ins')->assertUnauthorized();
        $this->apiJson('GET', '/appointments/time-slots')->assertUnauthorized();
    }
}
