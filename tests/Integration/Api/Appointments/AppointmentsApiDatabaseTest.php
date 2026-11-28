<?php

namespace Tests\Integration\Api\Appointments;

use App\Models\Appointment;
use App\Models\Client;
use App\Repositories\Contracts\ClientRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SetsUpApiBookings;
use Tests\TestCase;

class AppointmentsApiDatabaseTest extends TestCase
{
    use RefreshDatabase, SetsUpApiBookings;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBookingTenant();
    }

    public function test_booking_persists_appointment_pivot_and_reminders(): void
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
        ])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('appointments', ['id' => $id, 'client_id' => $client->id, 'branch_id' => $this->branch->id, 'status' => 'booked']);
        $this->assertDatabaseHas('appointment_service', ['appointment_id' => $id, 'service_id' => $service->id, 'staff_profile_id' => $staff->id]);
        $this->assertDatabaseCount('appointment_reminders', 2);
    }

    public function test_cancel_records_status_history_and_cancels_pending_reminders(): void
    {
        $owner = $this->apiUser('Owner');
        $appointment = Appointment::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->actingAsApi($owner)->apiJson('PUT', "/appointments/{$appointment->id}/cancel", ['reason' => 'client_requested'])->assertOk();

        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'status' => 'cancelled', 'cancellation_reason' => 'client_requested']);
        $this->assertDatabaseHas('appointment_status_histories', ['appointment_id' => $appointment->id, 'to_status' => 'cancelled', 'changed_by' => $owner->id]);
    }

    public function test_booking_with_existing_phone_reuses_client_instead_of_duplicating(): void
    {
        $owner = $this->apiUser('Owner');
        $start = now()->addDay()->setTime(12, 0);
        $existing = Client::factory()->create(['tenant_id' => $this->tenant->id, 'phone' => '9777777777']);
        $staff = $this->workingStaff($start);
        $service = $this->bookableService();

        $this->actingAsApi($owner)->apiJson('POST', '/appointments', [
            'client_name' => 'Someone',
            'client_phone' => '9777777777',
            'start_at' => $start->toDateTimeString(),
            'services' => [['service_id' => $service->id, 'staff_profile_id' => $staff->id]],
        ])->assertCreated();

        $this->assertDatabaseCount('clients', 1);
        $this->assertDatabaseHas('appointments', ['client_id' => $existing->id]);
    }

    public function test_client_repository_paginate_searches_within_tenant_only(): void
    {
        Client::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Visible Vee']);
        Client::factory()->create(['name' => 'Visible Other Tenant']);
        $this->actingAsApi($this->apiUser('Owner'))->apiJson('GET', '/clients')->assertOk();

        $page = app(ClientRepositoryInterface::class)->paginate('visible', 10);

        $this->assertSame(1, $page->total());
        $this->assertSame('Visible Vee', $page->items()[0]->name);
    }
}
