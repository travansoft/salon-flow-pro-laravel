<?php

namespace Tests\Integration\Incentive;

use App\Enums\CatalogItemType;
use App\Models\Bill;
use App\Models\BillLineItem;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\StaffProfile;
use App\Services\IncentiveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\CreatesIncentiveBills;
use Tests\TestCase;

class ProductIncentiveTest extends TestCase
{
    use ActsAsTenant, CreatesIncentiveBills, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
        $this->useTenantAndBranchContext();
    }

    private function soldProduct(StaffProfile $staff, string $amount): void
    {
        $category = ServiceCategory::factory()->create(['tenant_id' => $this->tenant->id, 'type' => 'product']);
        $product = Service::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'category_id' => $category->id]);
        $bill = Bill::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'status' => Bill::StatusPaid, 'created_at' => '2026-06-10']);

        BillLineItem::factory()->create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'bill_id' => $bill->id,
            'service_id' => $product->id, 'staff_profile_id' => $staff->id,
            'line_total' => $amount, 'discount_amount' => 0, 'cgst_amount' => 0, 'sgst_amount' => 0, 'igst_amount' => 0,
        ]);
    }

    public function test_default_product_incentive_is_four_percent(): void
    {
        $this->assertSame('4.00', (string) app(IncentiveService::class)->getSettings()->fresh()->product_incentive_percent);
    }

    public function test_product_sales_earn_the_flat_percent_without_any_target(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->soldProduct($staff, '1000.00');

        $progress = app(IncentiveService::class)->progressForAll(Carbon::parse('2026-06-15'), CatalogItemType::Product);

        $this->assertSame('40.00', $progress->get($staff->id)['incentive']);
    }

    public function test_product_incentive_percent_is_editable(): void
    {
        $service = app(IncentiveService::class);
        $service->updateSettings(['servicing_share_percent' => 70, 'referring_share_percent' => 30, 'product_incentive_percent' => 10]);
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->soldProduct($staff, '500.00');

        $progress = $service->progressForAll(Carbon::parse('2026-06-15'), CatalogItemType::Product);

        $this->assertSame('50.00', $progress->get($staff->id)['incentive']);
    }

    public function test_owner_profile_is_excluded_from_progress(): void
    {
        $owner = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id, 'is_owner' => true]);
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->soldProduct($owner, '1000.00');

        $progress = app(IncentiveService::class)->progressForAll(Carbon::parse('2026-06-15'), CatalogItemType::Product);

        $this->assertFalse($progress->has($owner->id));
        $this->assertTrue($progress->has($staff->id));
    }
}
