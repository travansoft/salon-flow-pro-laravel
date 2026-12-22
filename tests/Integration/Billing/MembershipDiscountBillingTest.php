<?php

namespace Tests\Integration\Billing;

use App\Models\Bill;
use App\Models\Client;
use App\Models\ClientMembership;
use App\Models\MembershipPlan;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\StaffProfile;
use App\Services\BillingService;
use App\Services\BranchContext;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\SetsUpBillingApi;
use Tests\TestCase;

class MembershipDiscountBillingTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase, SetsUpBillingApi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBillingApi();
        app(TenantContext::class)->set($this->tenant);
        app(BranchContext::class)->set($this->branch);
        $this->tenant->update(['gst_inclusive' => false, 'default_gst_rate' => 0]);
    }

    private function member(array $planAttributes): Client
    {
        $client = $this->client();
        $plan = MembershipPlan::factory()->create(['tenant_id' => $this->tenant->id, ...$planAttributes]);
        ClientMembership::factory()->create([
            'tenant_id' => $this->tenant->id, 'client_id' => $client->id, 'membership_plan_id' => $plan->id,
            'starts_on' => now()->subMonth()->toDateString(), 'ends_on' => now()->addMonth()->toDateString(),
        ]);

        return $client;
    }

    private function product(): Service
    {
        $category = ServiceCategory::factory()->create(['tenant_id' => $this->tenant->id, 'type' => 'product']);

        return Service::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'category_id' => $category->id, 'price' => 100, 'tax_rate' => 0]);
    }

    private function bill(Client $client, array $lines, float $discountPercent = 0): Bill
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $lines = array_map(fn (array $line): array => ['staff_profile_id' => $staff->id, 'tax_rate' => 0, 'quantity' => 1, ...$line], $lines);

        return app(BillingService::class)->createManualBill($client->id, 1, $lines, $discountPercent);
    }

    public function test_member_discount_applies_to_service_lines_only_by_default(): void
    {
        $client = $this->member(['discount_percent' => 10, 'applies_to_products' => false]);
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id]);
        $product = $this->product();

        $bill = $this->bill($client, [
            ['service_id' => $service->id, 'description' => 'Cut', 'unit_price' => 1000],
            ['service_id' => $product->id, 'description' => 'Serum', 'unit_price' => 100],
        ]);

        $this->assertSame('100.00', (string) $bill->discount_amount);
        $this->assertSame('1000.00', (string) $bill->total);
    }

    public function test_member_discount_includes_products_when_plan_allows(): void
    {
        $client = $this->member(['discount_percent' => 10, 'applies_to_products' => true]);
        $product = $this->product();

        $bill = $this->bill($client, [['service_id' => $product->id, 'description' => 'Serum', 'unit_price' => 100]]);

        $this->assertSame('10.00', (string) $bill->discount_amount);
    }

    public function test_non_stackable_plan_yields_to_a_manual_discount(): void
    {
        $client = $this->member(['discount_percent' => 10, 'stackable' => false]);

        $bill = $this->bill($client, [['description' => 'Cut', 'unit_price' => 1000]], discountPercent: 5);

        $this->assertSame('50.00', (string) $bill->discount_amount);
    }

    public function test_stackable_plan_adds_to_a_manual_discount(): void
    {
        $client = $this->member(['discount_percent' => 10, 'stackable' => true]);

        $bill = $this->bill($client, [['description' => 'Cut', 'unit_price' => 1000]], discountPercent: 5);

        $this->assertSame('150.00', (string) $bill->discount_amount);
        $this->assertSame('850.00', (string) $bill->total);
    }

    public function test_client_without_membership_gets_no_discount(): void
    {
        $bill = $this->bill($this->client(), [['description' => 'Cut', 'unit_price' => 1000]]);

        $this->assertSame('0.00', (string) $bill->discount_amount);
    }
}
