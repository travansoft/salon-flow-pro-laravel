<?php

namespace Tests\Feature\Appointments;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class AppointmentDayCountTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    public function test_header_counts_appointments_by_status(): void
    {
        $this->setUpTenant();
        $this->seed(PermissionSeeder::class);
        $branch = Branch::defaultForTenant($this->tenant->id);
        $owner = User::factory()->for($this->tenant)->create();
        $owner->assignRole('Owner');
        $this->assignToBranch($owner, $branch);
        $attributes = ['tenant_id' => $this->tenant->id, 'branch_id' => $branch->id, 'start_at' => today()->setHour(11), 'end_at' => today()->setHour(12)];
        Appointment::factory()->count(2)->create([...$attributes, 'status' => Appointment::StatusBooked]);
        Appointment::factory()->create([...$attributes, 'status' => Appointment::StatusCompleted]);

        $response = $this->actingAs($owner)->getFromTenant('/appointments');

        $response->assertOk()->assertSeeInOrder(['3 appointments', '2 booked', '1 completed']);
    }
}
