<?php

namespace Tests\Regression\ProductTargets;

use App\Models\Bill;
use App\Models\BillLineItem;
use App\Models\Service;
use App\Models\StaffProfile;
use App\Models\StaffTarget;
use App\Services\IncentiveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\CreatesIncentiveBills;
use Tests\TestCase;

class ProductSalesNoLongerCountTowardServiceIncentiveFixTest extends TestCase
{
    use ActsAsTenant, CreatesIncentiveBills, RefreshDatabase;

    /**
     * Bug guard: product sales have their own monthly target, so a product
     * line must not inflate the service achievement used for incentive slabs.
     */
    public function test_product_sales_do_not_inflate_service_incentive_progress(): void
    {
        $this->setUpTenant();
        $this->useTenantAndBranchContext();

        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $product = Service::factory()->product()->create(['tenant_id' => $this->tenant->id]);
        StaffTarget::factory()->create(['tenant_id' => $this->tenant->id, 'staff_profile_id' => $staff->id, 'month' => '2026-06-01', 'target_amount' => 1000]);

        $bill = Bill::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'status' => Bill::StatusPaid,
            'created_at' => '2026-06-10',
        ]);
        BillLineItem::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'bill_id' => $bill->id,
            'service_id' => $product->id,
            'staff_profile_id' => $staff->id,
            'line_total' => 5000,
            'discount_amount' => 0,
            'cgst_amount' => 0,
            'sgst_amount' => 0,
            'igst_amount' => 0,
        ]);

        $progress = app(IncentiveService::class)->progressForAll(Carbon::parse('2026-06-01'))->get($staff->id);

        $this->assertSame('0.00', $progress['achieved']);
    }
}
