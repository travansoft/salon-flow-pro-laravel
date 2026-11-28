<?php

namespace Tests\Integration\ProductTargets;

use App\Enums\CatalogItemType;
use App\Models\Bill;
use App\Models\BillLineItem;
use App\Models\Service;
use App\Models\StaffProfile;
use App\Models\StaffTarget;
use App\Services\IncentiveService;
use App\Services\TargetTrackerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\CreatesIncentiveBills;
use Tests\TestCase;

class ProductTargetTrackingTest extends TestCase
{
    use ActsAsTenant, CreatesIncentiveBills, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
        $this->useTenantAndBranchContext();
    }

    private function soldLine(StaffProfile $staff, ?Service $service, string $amount): void
    {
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
            'service_id' => $service?->id,
            'staff_profile_id' => $staff->id,
            'line_total' => $amount,
            'discount_amount' => 0,
            'cgst_amount' => 0,
            'sgst_amount' => 0,
            'igst_amount' => 0,
        ]);
    }

    public function test_product_and_service_sales_are_tracked_against_separate_targets(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id]);
        $product = Service::factory()->product()->create(['tenant_id' => $this->tenant->id]);
        StaffTarget::factory()->create(['tenant_id' => $this->tenant->id, 'staff_profile_id' => $staff->id, 'month' => '2026-06-01', 'target_amount' => 10000]);
        StaffTarget::factory()->product()->create(['tenant_id' => $this->tenant->id, 'staff_profile_id' => $staff->id, 'month' => '2026-06-01', 'target_amount' => 2000]);
        $this->soldLine($staff, $service, '4000');
        $this->soldLine($staff, $product, '700');

        $tracker = app(TargetTrackerService::class);
        $serviceView = $tracker->forMonth(Carbon::parse('2026-06-01'), Carbon::parse('2026-06-30'), CatalogItemType::Service)['staff']->get($staff->id);
        $productView = $tracker->forMonth(Carbon::parse('2026-06-01'), Carbon::parse('2026-06-30'), CatalogItemType::Product)['staff']->get($staff->id);

        $this->assertSame('4000.00', $serviceView['actual']);
        $this->assertSame('10000.00', $serviceView['target']);
        $this->assertSame('700.00', $productView['actual']);
        $this->assertSame('2000.00', $productView['target']);
    }

    public function test_manual_lines_without_a_catalogue_item_count_as_services(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->soldLine($staff, null, '900');

        $tracker = app(TargetTrackerService::class);

        $this->assertSame('900.00', $tracker->forMonth(Carbon::parse('2026-06-01'), Carbon::parse('2026-06-30'))['salon']['actual']);
        $this->assertSame('0.00', $tracker->forMonth(Carbon::parse('2026-06-01'), Carbon::parse('2026-06-30'), CatalogItemType::Product)['salon']['actual']);
    }

    public function test_copy_targets_only_copies_the_chosen_type(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        StaffTarget::factory()->product()->create(['tenant_id' => $this->tenant->id, 'staff_profile_id' => $staff->id, 'month' => '2026-05-01', 'target_amount' => 3000]);

        $copied = app(IncentiveService::class)->copyTargets(Carbon::parse('2026-05-01'), Carbon::parse('2026-06-01'), CatalogItemType::Product);

        $this->assertSame(1, $copied);
        $this->assertDatabaseHas('staff_targets', ['staff_profile_id' => $staff->id, 'month' => '2026-06-01', 'type' => 'product', 'target_amount' => 3000]);
        $this->assertDatabaseMissing('staff_targets', ['staff_profile_id' => $staff->id, 'month' => '2026-06-01', 'type' => 'service']);
    }
}
