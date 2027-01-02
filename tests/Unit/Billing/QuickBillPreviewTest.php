<?php

namespace Tests\Unit\Billing;

use App\Models\Tenant;
use App\Services\BillingService;
use App\Services\QuickBillService;
use App\Services\TenantContext;
use Mockery;
use Tests\TestCase;

class QuickBillPreviewTest extends TestCase
{
    public function test_preview_prices_lines_without_staff_and_never_saves(): void
    {
        $tenantContext = new TenantContext;
        $tenantContext->set((new Tenant)->forceFill(['id' => 1, 'default_gst_rate' => 5]));
        $billing = Mockery::mock(BillingService::class);
        $billing->shouldReceive('createManualBill')->never();
        $billing->shouldReceive('calculate')->once()
            ->withArgs(fn (array $lines): bool => $lines[0]['staff_profile_id'] === null && $lines[0]['tax_rate'] === 5.0 && $lines[0]['unit_price'] === 200.0)
            ->andReturn(['total' => '200.00']);

        $totals = (new QuickBillService($billing, $tenantContext))->preview([['unit_price' => 200]], []);

        $this->assertSame('200.00', $totals['total']);
    }
}
