<?php

namespace Tests\Regression\Billing;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\StaffProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpBillingApi;
use Tests\TestCase;

class AftercareProductAndMissingStaffFixTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, SetsUpBillingApi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBillingApi();
    }

    public function test_aftercare_product_can_be_billed_with_a_staff_member_not_mapped_to_it(): void
    {
        $category = ServiceCategory::factory()->create(['tenant_id' => $this->tenant->id, 'type' => 'product']);
        $product = Service::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'category_id' => $category->id]);
        $product->staff()->attach(StaffProfile::factory()->create(['tenant_id' => $this->tenant->id])->id);
        $unmapped = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);

        $response = $this->actingAsApi($this->userWithRole('Owner'))->apiJson('POST', '/bills', [
            'items' => [['service_id' => $product->id, 'staff_profile_id' => $unmapped->id]],
        ]);

        $response->assertCreated();
    }

    public function test_bill_without_staff_is_rejected_on_the_web_settle_endpoint(): void
    {
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id]);

        $response = $this->actingAs($this->userWithRole('Owner'))->postJson($this->tenantUrl('/bills/settle'), [
            'items' => [['service_id' => $service->id]],
            'payment_method' => 'cash',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('items.0.staff_profile_id');
    }
}
