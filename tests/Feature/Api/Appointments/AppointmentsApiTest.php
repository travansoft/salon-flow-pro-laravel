<?php

namespace Tests\Feature\Api\Appointments;

use App\Models\Appointment;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SetsUpApiBookings;
use Tests\TestCase;

class AppointmentsApiTest extends TestCase
{
    use RefreshDatabase, SetsUpApiBookings;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBookingTenant();
    }

    private function book(array $overrides = []): Appointment
    {
        $owner = $this->apiUser('Owner');
        $start = now()->addDay()->setTime(10, 0);
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);
        $staff = $this->workingStaff($start);
        $service = $this->bookableService();

        $id = $this->actingAsApi($owner)->apiJson('POST', '/appointments', [
            'client_id' => $client->id,
            'start_at' => $start->toDateTimeString(),
            'services' => [['service_id' => $service->id, 'staff_profile_id' => $staff->id]],
            ...$overrides,
        ])->assertCreated()->json('data.id');

        return Appointment::findOrFail($id);
    }

    public function test_owner_can_book_an_appointment_and_gets_json_back(): void
    {
        $owner = $this->apiUser('Owner');
        $start = now()->addDay()->setTime(10, 0);
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);
        $staff = $this->workingStaff($start);
        $service = $this->bookableService();

        $response = $this->actingAsApi($owner)->apiJson('POST', '/appointments', [
            'client_id' => $client->id,
            'start_at' => $start->toDateTimeString(),
            'notes' => 'Bring reference photo',
            'services' => [['service_id' => $service->id, 'staff_profile_id' => $staff->id]],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'booked')
            ->assertJsonPath('data.client.id', $client->id)
            ->assertJsonPath('data.services.0.staff_name', $staff->name)
            ->assertJsonPath('data.total', 500);
    }

    public function test_booking_with_new_client_name_and_phone_creates_the_client(): void
    {
        $owner = $this->apiUser('Owner');
        $start = now()->addDay()->setTime(11, 0);
        $staff = $this->workingStaff($start);
        $service = $this->bookableService();

        $response = $this->actingAsApi($owner)->apiJson('POST', '/appointments', [
            'client_name' => 'Asha',
            'client_phone' => '9876543210',
            'start_at' => $start->toDateTimeString(),
            'services' => [['service_id' => $service->id, 'staff_profile_id' => $staff->id]],
        ]);

        $response->assertCreated()->assertJsonPath('data.client.name', 'Asha');
    }

    public function test_booking_validation_requires_start_and_services(): void
    {
        $owner = $this->apiUser('Owner');

        $response = $this->actingAsApi($owner)->apiJson('POST', '/appointments', []);

        $response->assertStatus(422)->assertJsonValidationErrors(['start_at', 'services', 'client_name']);
    }

    public function test_booking_returns_422_when_staff_is_unavailable(): void
    {
        $this->tenant->update(['check_staff_availability' => true]);
        $owner = $this->apiUser('Owner');
        $start = now()->addDay()->setTime(20, 0);
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);
        $staff = $this->workingStaff($start);
        $service = $this->bookableService();

        $response = $this->actingAsApi($owner)->apiJson('POST', '/appointments', [
            'client_id' => $client->id,
            'start_at' => $start->toDateTimeString(),
            'services' => [['service_id' => $service->id, 'staff_profile_id' => $staff->id]],
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('services');
    }

    public function test_index_lists_appointments_for_a_date(): void
    {
        $appointment = $this->book();
        $owner = $this->apiUser('Owner');

        $response = $this->actingAsApi($owner)->apiJson('GET', '/appointments?date='.$appointment->start_at->toDateString());

        $response->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $appointment->id);
    }

    public function test_index_rejects_invalid_date(): void
    {
        $owner = $this->apiUser('Owner');

        $this->actingAsApi($owner)->apiJson('GET', '/appointments?date=nonsense')
            ->assertStatus(422)->assertJsonValidationErrors('date');
    }

    public function test_show_returns_appointment_and_404_for_unknown(): void
    {
        $appointment = $this->book();
        $owner = $this->apiUser('Owner');

        $this->actingAsApi($owner)->apiJson('GET', "/appointments/{$appointment->id}")
            ->assertOk()->assertJsonPath('data.id', $appointment->id);
        $this->actingAsApi($owner)->apiJson('GET', '/appointments/999999')->assertNotFound();
    }

    public function test_owner_can_reschedule_cancel_and_mark_no_show(): void
    {
        $appointment = $this->book();
        $owner = $this->apiUser('Owner');
        $newStart = $appointment->start_at->copy()->addHours(2);

        $this->actingAsApi($owner)->apiJson('PUT', "/appointments/{$appointment->id}/reschedule", ['start_at' => $newStart->toDateTimeString()])
            ->assertOk()->assertJsonPath('data.start_at', $newStart->toIso8601String());

        $this->actingAsApi($owner)->apiJson('PUT', "/appointments/{$appointment->id}/no-show")
            ->assertOk()->assertJsonPath('data.status', 'no_show');

        $this->actingAsApi($owner)->apiJson('PUT', "/appointments/{$appointment->id}/cancel", ['reason' => 'other'])
            ->assertOk()->assertJsonPath('data.status', 'cancelled');
    }

    public function test_cancel_requires_a_valid_reason(): void
    {
        $appointment = $this->book();
        $owner = $this->apiUser('Owner');

        $this->actingAsApi($owner)->apiJson('PUT', "/appointments/{$appointment->id}/cancel", ['reason' => 'bored'])
            ->assertStatus(422)->assertJsonValidationErrors('reason');
    }

    public function test_options_returns_services_staff_and_time_slots(): void
    {
        $owner = $this->apiUser('Owner');
        $this->bookableService();
        $this->workingStaff(now());

        $this->actingAsApi($owner)->apiJson('GET', '/appointments/options')
            ->assertOk()
            ->assertJsonStructure(['services' => [['id', 'name', 'duration_minutes', 'price']], 'staff' => [['id', 'name', 'service_ids']], 'time_slots']);
    }

    public function test_front_desk_can_book_but_stylist_cannot(): void
    {
        $stylist = $this->apiUser('Stylist');
        $frontDesk = $this->apiUser('FrontDesk');
        $start = now()->addDay()->setTime(10, 0);
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);
        $staff = $this->workingStaff($start);
        $service = $this->bookableService();
        $payload = [
            'client_id' => $client->id,
            'start_at' => $start->toDateTimeString(),
            'services' => [['service_id' => $service->id, 'staff_profile_id' => $staff->id]],
        ];

        $this->actingAsApi($stylist)->apiJson('POST', '/appointments', $payload)->assertForbidden();
        $this->actingAsApi($frontDesk)->apiJson('POST', '/appointments', $payload)->assertCreated();
    }

    public function test_stylist_can_view_but_not_cancel_or_mark_no_show(): void
    {
        $appointment = $this->book();
        $stylist = $this->apiUser('Stylist');

        $this->actingAsApi($stylist)->apiJson('GET', "/appointments/{$appointment->id}")->assertOk();
        $this->actingAsApi($stylist)->apiJson('PUT', "/appointments/{$appointment->id}/cancel", ['reason' => 'other'])->assertForbidden();
        $this->actingAsApi($stylist)->apiJson('PUT', "/appointments/{$appointment->id}/no-show")->assertForbidden();
    }

    public function test_guest_gets_401(): void
    {
        $this->apiJson('GET', '/appointments')->assertUnauthorized();
        $this->apiJson('POST', '/appointments', [])->assertUnauthorized();
    }
}
