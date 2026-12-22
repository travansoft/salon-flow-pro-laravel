<?php

namespace Tests\Integration\Staff;

use App\Models\Service;
use App\Models\StaffProfile;
use App\Rules\StaffEligibleForItem;
use App\Services\BranchContext;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\SetsUpBillingApi;
use Tests\TestCase;

class StaffEligibleForItemTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase, SetsUpBillingApi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBillingApi();
        app(TenantContext::class)->set($this->tenant);
        app(BranchContext::class)->set($this->branch);
    }

    public function test_unrestricted_service_permits_any_staff(): void
    {
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id]);
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->assertTrue(StaffEligibleForItem::permits($service, $staff->id));
    }

    public function test_restricted_service_permits_only_mapped_staff(): void
    {
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'restrict_staff' => true]);
        $mapped = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $unmapped = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $service->staff()->attach($mapped->id);

        $this->assertTrue(StaffEligibleForItem::permits($service, $mapped->id));
        $this->assertFalse(StaffEligibleForItem::permits($service, $unmapped->id));
    }

    public function test_owner_profile_is_always_eligible(): void
    {
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'restrict_staff' => true]);
        $owner = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id, 'is_owner' => true]);

        $this->assertTrue(StaffEligibleForItem::permits($service, $owner->id));
    }

    public function test_manual_line_without_service_permits_any_staff(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->assertTrue(StaffEligibleForItem::permits(null, $staff->id));
    }
}
