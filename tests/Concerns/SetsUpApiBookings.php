<?php

namespace Tests\Concerns;

use App\Models\Branch;
use App\Models\Service;
use App\Models\StaffProfile;
use App\Models\StaffShift;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Carbon;

trait SetsUpApiBookings
{
    use ActsAsTenant, MakesApiRequests;

    protected function setUpBookingTenant(): void
    {
        $this->setUpTenant();
        $this->branch = Branch::defaultForTenant($this->tenant->id);
        $this->seed(PermissionSeeder::class);
    }

    protected function apiUser(string $role): User
    {
        $user = User::factory()->for($this->tenant)->create();
        $user->assignRole($role);
        $this->assignToBranch($user);

        return $user;
    }

    protected function workingStaff(Carbon $day): StaffProfile
    {
        $staffProfile = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);

        StaffShift::factory()->create([
            'tenant_id' => $this->tenant->id,
            'staff_profile_id' => $staffProfile->id,
            'day_of_week' => $day->dayOfWeek,
            'start_time' => '09:00',
            'end_time' => '18:00',
            'is_working' => true,
        ]);

        return $staffProfile;
    }

    protected function bookableService(): Service
    {
        return Service::factory()->create([
            'tenant_id' => $this->tenant->id,
            'duration_minutes' => 30,
            'price' => 500,
        ]);
    }
}
