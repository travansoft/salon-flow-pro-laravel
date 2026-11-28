<?php

namespace Tests\Regression\Api\Appointments;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SetsUpApiBookings;
use Tests\TestCase;

class AppointmentsApiRegressionTest extends TestCase
{
    use RefreshDatabase, SetsUpApiBookings;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBookingTenant();
    }

    public function test_double_booking_the_same_staff_is_rejected_when_availability_checking_is_on(): void
    {
        $this->tenant->update(['check_staff_availability' => true]);
        $owner = $this->apiUser('Owner');
        $start = now()->addDay()->setTime(10, 0);
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);
        $staff = $this->workingStaff($start);
        $service = $this->bookableService();
        $payload = [
            'client_id' => $client->id,
            'start_at' => $start->toDateTimeString(),
            'services' => [['service_id' => $service->id, 'staff_profile_id' => $staff->id]],
        ];

        $this->actingAsApi($owner)->apiJson('POST', '/appointments', $payload)->assertCreated();
        $this->actingAsApi($owner)->apiJson('POST', '/appointments', $payload)->assertStatus(422);

        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_second_no_show_flags_client_as_frequent_no_show(): void
    {
        $owner = $this->apiUser('Owner');
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);
        $first = Appointment::factory()->create(['tenant_id' => $this->tenant->id, 'client_id' => $client->id]);
        $second = Appointment::factory()->create(['tenant_id' => $this->tenant->id, 'client_id' => $client->id]);

        $this->actingAsApi($owner)->apiJson('PUT', "/appointments/{$first->id}/no-show")
            ->assertJsonPath('data.client.is_frequent_no_show', false);
        $this->actingAsApi($owner)->apiJson('PUT', "/appointments/{$second->id}/no-show")
            ->assertJsonPath('data.client.is_frequent_no_show', true);
    }

    public function test_other_tenants_clients_and_appointments_are_not_reachable(): void
    {
        $owner = $this->apiUser('Owner');
        $otherTenant = Tenant::factory()->create();
        $foreignClient = Client::factory()->create(['tenant_id' => $otherTenant->id]);
        $foreignAppointment = Appointment::factory()->create(['tenant_id' => $otherTenant->id]);

        $this->actingAsApi($owner)->apiJson('GET', "/clients/{$foreignClient->id}")->assertNotFound();
        $this->actingAsApi($owner)->apiJson('GET', "/appointments/{$foreignAppointment->id}")->assertNotFound();
        $this->actingAsApi($owner)->apiJson('POST', '/appointments', [
            'client_id' => $foreignClient->id,
            'start_at' => now()->addDay()->toDateTimeString(),
            'services' => [['service_id' => 1, 'staff_profile_id' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors('client_id');
    }
}
