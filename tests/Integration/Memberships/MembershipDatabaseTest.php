<?php

namespace Tests\Integration\Memberships;

use App\Models\MembershipPlan;
use App\Models\Tenant;
use App\Services\BranchContext;
use App\Services\MembershipService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\SetsUpBillingApi;
use Tests\TestCase;

class MembershipDatabaseTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase, SetsUpBillingApi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBillingApi();
        app(TenantContext::class)->set($this->tenant);
        app(BranchContext::class)->set($this->branch);
    }

    public function test_assign_persists_a_term_of_the_plan_length(): void
    {
        $client = $this->client();
        $plan = MembershipPlan::factory()->create(['tenant_id' => $this->tenant->id, 'duration_years' => 1, 'fee' => 900]);

        $membership = app(MembershipService::class)->assign($client, $plan, 1, '2030-03-01');

        $this->assertDatabaseHas('client_memberships', [
            'id' => $membership->id,
            'tenant_id' => $this->tenant->id,
            'client_id' => $client->id,
            'ends_on' => '2031-02-28 00:00:00',
            'fee_paid' => 900,
        ]);
    }

    public function test_renewing_while_active_starts_after_the_current_term(): void
    {
        $client = $this->client();
        $plan = MembershipPlan::factory()->create(['tenant_id' => $this->tenant->id]);
        $service = app(MembershipService::class);

        $first = $service->assign($client, $plan, 1);
        $renewal = $service->assign($client, $plan, 1);

        $this->assertSame($first->ends_on->addDay()->toDateString(), $renewal->starts_on->toDateString());
    }

    public function test_plans_are_tenant_scoped(): void
    {
        $other = Tenant::factory()->create();
        MembershipPlan::factory()->create(['tenant_id' => $other->id]);
        MembershipPlan::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->assertCount(1, app(MembershipService::class)->plans());
    }
}
