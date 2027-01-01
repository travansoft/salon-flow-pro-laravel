<?php

namespace Tests\Integration\Billing;

use App\Models\Bill;
use App\Models\Client;
use App\Models\Service;
use App\Models\ServiceTaxRate;
use App\Models\User;
use App\Services\BillingService;
use App\Services\BranchContext;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\CreatesEligibleStaff;
use Tests\TestCase;

class DatedGstRateBillingTest extends TestCase
{
    use ActsAsTenant, CreatesEligibleStaff, RefreshDatabase;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
        app(TenantContext::class)->set($this->tenant);
        app(BranchContext::class)->set($this->setUpBranch());
        $this->service = Service::factory()->create(['tenant_id' => $this->tenant->id, 'tax_rate' => 18]);
        ServiceTaxRate::factory()->create(['service_id' => $this->service->id, 'tax_rate' => 5, 'effective_from' => '2026-06-01']);
    }

    public function test_a_bill_uses_the_rate_in_force_on_its_date(): void
    {
        $before = $this->billDated('2026-05-31');
        $after = $this->billDated('2026-06-01');

        $this->assertSame('18.00', (string) $before->lineItems->first()->tax_rate);
        $this->assertSame('5.00', (string) $after->lineItems->first()->tax_rate);
        $this->assertSame('1050.00', (string) $after->total);
    }

    public function test_an_issued_bill_keeps_its_rate_when_a_new_rate_is_added(): void
    {
        $bill = $this->billDated('2026-07-01');

        ServiceTaxRate::factory()->create(['service_id' => $this->service->id, 'tax_rate' => 12, 'effective_from' => '2026-06-15']);

        $this->assertSame('5.00', (string) $bill->fresh()->lineItems->first()->tax_rate);
    }

    private function billDated(string $date): Bill
    {
        return app(BillingService::class)->createManualBill(
            Client::factory()->create(['tenant_id' => $this->tenant->id])->id,
            User::factory()->for($this->tenant)->create()->id,
            [[
                'description' => 'Haircut',
                'service_id' => $this->service->id,
                'staff_profile_id' => $this->eligibleStaffFor($this->service)->id,
                'unit_price' => 1050,
                'tax_rate' => 18,
            ]],
            billDate: Carbon::parse($date),
        );
    }
}
