<?php

namespace Tests\Integration\Billing;

use App\Models\Client;
use App\Models\ClientMembership;
use App\Models\MembershipPlan;
use App\Models\Service;
use App\Models\User;
use App\Services\BranchContext;
use App\Services\QuickBillService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\CreatesEligibleStaff;
use Tests\TestCase;

class BillPreviewMatchesSavedBillTest extends TestCase
{
    use ActsAsTenant, CreatesEligibleStaff, RefreshDatabase;

    public function test_preview_shows_the_membership_discount_and_the_total_that_is_saved(): void
    {
        $this->setUpTenant();
        app(TenantContext::class)->set($this->tenant);
        app(BranchContext::class)->set($this->setUpBranch());
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id, 'price' => 999, 'tax_rate' => 5]);
        $plan = MembershipPlan::factory()->create(['tenant_id' => $this->tenant->id, 'discount_percent' => 15, 'stackable' => false]);
        $membership = ClientMembership::factory()->create([
            'tenant_id' => $this->tenant->id,
            'client_id' => Client::factory()->create(['tenant_id' => $this->tenant->id])->id,
            'membership_plan_id' => $plan->id,
            'starts_on' => now()->subMonth()->toDateString(),
            'ends_on' => now()->addMonth()->toDateString(),
        ]);
        $items = [['service_id' => $service->id, 'staff_profile_id' => $this->eligibleStaffFor($service)->id]];
        $quickBill = app(QuickBillService::class);

        $preview = $quickBill->preview($items, ['client_id' => $membership->client_id], discountPercent: 50);
        $bill = $quickBill->create($items, ['client_id' => $membership->client_id], User::factory()->for($this->tenant)->create()->id, 50);

        $this->assertTrue($preview['membership']['blocks_manual_discount']);
        $this->assertSame('149.85', $preview['discount_amount']);
        $this->assertSame((string) $bill->total, $preview['total']);
        $this->assertSame((string) $bill->tax_amount, $preview['tax_amount']);
        $this->assertSame((string) $bill->cgst_amount, $preview['cgst_amount']);
    }
}
