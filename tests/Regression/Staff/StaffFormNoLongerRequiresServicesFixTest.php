<?php

namespace Tests\Regression\Staff;

use App\Models\Designation;
use App\Models\Service;
use App\Models\StaffProfile;
use App\Rules\StaffEligibleForItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\SetsUpBillingApi;
use Tests\TestCase;

class StaffFormNoLongerRequiresServicesFixTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase, SetsUpBillingApi;

    public function test_staff_member_can_be_created_without_mapping_any_service_and_still_bill_any_service(): void
    {
        $this->setUpBillingApi();
        $this->withSession(['current_branch_id' => $this->branch->id]);
        $designation = Designation::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->actingAs($this->userWithRole('Manager'))->postToTenant('/staff', ['name' => 'Fresh Hire', 'designation_id' => $designation->id])->assertRedirect();

        $staff = StaffProfile::query()->where('name', 'Fresh Hire')->firstOrFail();
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id]);

        $this->assertCount(0, $staff->services);
        $this->assertTrue(StaffEligibleForItem::permits($service, $staff->id));
    }
}
