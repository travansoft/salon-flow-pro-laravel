<?php

namespace Tests\Regression\Memberships;

use App\Models\ClientMembership;
use App\Models\MembershipPlan;
use App\Models\StaffProfile;
use App\Services\BillingService;
use App\Services\BranchContext;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\SetsUpBillingApi;
use Tests\TestCase;

class ExpiredMembershipNoLongerDiscountsFixTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase, SetsUpBillingApi;

    public function test_expired_membership_gives_no_discount_on_a_new_bill(): void
    {
        $this->setUpBillingApi();
        app(TenantContext::class)->set($this->tenant);
        app(BranchContext::class)->set($this->branch);
        $this->tenant->update(['gst_inclusive' => false]);

        $client = $this->client();
        $plan = MembershipPlan::factory()->create(['tenant_id' => $this->tenant->id, 'discount_percent' => 25]);
        ClientMembership::factory()->create([
            'tenant_id' => $this->tenant->id, 'client_id' => $client->id, 'membership_plan_id' => $plan->id,
            'starts_on' => now()->subYears(2)->toDateString(), 'ends_on' => now()->subDay()->toDateString(),
        ]);
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);

        $bill = app(BillingService::class)->createManualBill($client->id, 1, [
            ['description' => 'Cut', 'unit_price' => 1000, 'tax_rate' => 0, 'staff_profile_id' => $staff->id],
        ]);

        $this->assertSame('0.00', (string) $bill->discount_amount);
    }
}
