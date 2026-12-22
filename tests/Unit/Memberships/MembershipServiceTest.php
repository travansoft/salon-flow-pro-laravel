<?php

namespace Tests\Unit\Memberships;

use App\Models\ClientMembership;
use App\Models\MembershipPlan;
use App\Repositories\Contracts\ClientMembershipRepositoryInterface;
use App\Repositories\Contracts\MembershipPlanRepositoryInterface;
use App\Services\BillingService;
use App\Services\MembershipService;
use App\Services\TenantContext;
use Illuminate\Support\Carbon;
use Mockery;
use Tests\TestCase;

class MembershipServiceTest extends TestCase
{
    private function service(): MembershipService
    {
        return new MembershipService(
            Mockery::mock(MembershipPlanRepositoryInterface::class),
            Mockery::mock(ClientMembershipRepositoryInterface::class),
            Mockery::mock(BillingService::class),
            new TenantContext,
        );
    }

    private function membership(string $startsOn, string $endsOn): ClientMembership
    {
        $membership = new ClientMembership(['starts_on' => $startsOn, 'ends_on' => $endsOn]);
        $membership->setRelation('plan', new MembershipPlan(['name' => 'Gold', 'discount_percent' => 15, 'applies_to_products' => true, 'stackable' => false]));

        return $membership;
    }

    public function test_status_is_active_within_term(): void
    {
        $membership = $this->membership(now()->subMonth()->toDateString(), now()->addMonth()->toDateString());

        $this->assertSame('active', $this->service()->status($membership));
    }

    public function test_status_is_expired_after_end_date(): void
    {
        $membership = $this->membership(now()->subYear()->toDateString(), now()->subDay()->toDateString());

        $this->assertSame('expired', $this->service()->status($membership));
    }

    public function test_status_is_upcoming_before_start_date(): void
    {
        $membership = $this->membership(now()->addDay()->toDateString(), now()->addYear()->toDateString());

        $this->assertSame('upcoming', $this->service()->status($membership));
    }

    public function test_summary_exposes_plan_flags_for_the_api(): void
    {
        $end = Carbon::parse('2030-05-01')->toDateString();
        $summary = $this->service()->summaryFor($this->membership('2029-05-02', $end));

        $this->assertSame([
            'active' => true,
            'plan_name' => 'Gold',
            'discount_percent' => 15.0,
            'applies_to_products' => true,
            'stackable' => false,
            'ends_on' => '2030-05-01',
        ], $summary);
    }

    public function test_summary_is_null_without_membership(): void
    {
        $this->assertNull($this->service()->summaryFor(null));
    }
}
