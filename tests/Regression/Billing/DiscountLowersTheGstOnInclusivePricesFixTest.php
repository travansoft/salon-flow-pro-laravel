<?php

namespace Tests\Regression\Billing;

use App\Models\Bill;
use App\Models\User;
use App\Services\BillingService;
use App\Services\BranchContext;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\SetsUpBillingApi;
use Tests\TestCase;

class DiscountLowersTheGstOnInclusivePricesFixTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase, SetsUpBillingApi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBillingApi();
        app(TenantContext::class)->set($this->tenant);
        app(BranchContext::class)->set($this->branch);
    }

    private function bill(float $discountAmount): Bill
    {
        return app(BillingService::class)->createManualBill(
            $this->client()->id,
            User::factory()->for($this->tenant)->create()->id,
            [['description' => 'Hair Color', 'unit_price' => 1180, 'tax_rate' => 18]],
            discountAmount: $discountAmount,
        );
    }

    public function test_gst_is_charged_on_the_discounted_price_only(): void
    {
        $bill = $this->bill(118);

        $this->assertSame('162.00', (string) $bill->tax_amount);
        $this->assertSame('81.00', (string) $bill->cgst_amount);
        $this->assertSame('81.00', (string) $bill->sgst_amount);
        $this->assertSame('1062.00', (string) $bill->total);
        $this->assertSame('900.00', $bill->gstBreakdownByRate()['18.00']['taxable']);
    }

    public function test_bill_figures_still_add_up_to_the_total(): void
    {
        $bill = $this->bill(118);

        $total = bcadd(bcsub((string) $bill->subtotal, (string) $bill->discount_amount, 2), (string) $bill->tax_amount, 2);

        $this->assertSame((string) $bill->total, $total);
        $this->assertSame('118.00', (string) $bill->discount_amount);
    }

    public function test_a_bill_without_a_discount_is_unchanged(): void
    {
        $bill = $this->bill(0);

        $this->assertSame('1000.00', (string) $bill->subtotal);
        $this->assertSame('180.00', (string) $bill->tax_amount);
        $this->assertSame('1180.00', (string) $bill->total);
    }
}
