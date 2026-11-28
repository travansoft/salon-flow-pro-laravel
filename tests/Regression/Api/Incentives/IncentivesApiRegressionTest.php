<?php

namespace Tests\Regression\Api\Incentives;

use App\Models\Bill;
use App\Models\StaffProfile;
use App\Models\StaffTarget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\CreatesApiUsers;
use Tests\Concerns\CreatesIncentiveBills;
use Tests\Concerns\MakesApiRequests;
use Tests\TestCase;

class IncentivesApiRegressionTest extends TestCase
{
    use ActsAsTenant, CreatesApiUsers, CreatesIncentiveBills, MakesApiRequests, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpApiTenant();
    }

    public function test_copy_targets_never_overwrites_an_existing_target(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        StaffTarget::factory()->create(['tenant_id' => $this->tenant->id, 'staff_profile_id' => $staff->id, 'month' => '2026-06-01', 'target_amount' => 1000]);
        StaffTarget::factory()->create(['tenant_id' => $this->tenant->id, 'staff_profile_id' => $staff->id, 'month' => '2026-07-01', 'target_amount' => 7777]);
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('POST', '/incentives/targets/copy', ['from_month' => '2026-06', 'to_month' => '2026-07'])
            ->assertOk()
            ->assertJsonPath('copied', 0)
            ->assertJsonPath('data.0.target', 7777);
    }

    public function test_unpaid_bills_do_not_count_towards_progress(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->billWithLine('9000', $staff, null, Bill::StatusUnpaid);
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('GET', '/incentives/progress?month=2026-06')->assertOk()->assertJsonPath('data.0.achieved', 0);
    }

    public function test_referral_credit_goes_to_the_referrer_and_splits_the_line(): void
    {
        $servicing = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $referrer = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->billWithLine('1000', $servicing, $referrer);
        $this->actingAsApi($this->userWithRole('Owner'));

        $rows = collect($this->apiJson('GET', '/incentives/progress?month=2026-06')->assertOk()->json('data'))->keyBy('staff.id');

        $this->assertSame(700.0, (float) $rows[$servicing->id]['servicing_credit']);
        $this->assertSame(300.0, (float) $rows[$referrer->id]['referral_credit']);
    }

    public function test_product_type_progress_never_earns_slab_incentive(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        StaffTarget::factory()->create(['tenant_id' => $this->tenant->id, 'staff_profile_id' => $staff->id, 'month' => '2026-06-01', 'type' => 'product', 'target_amount' => 1000]);
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('GET', '/incentives/progress?month=2026-06&type=product')
            ->assertOk()
            ->assertJsonPath('type', 'product')
            ->assertJsonPath('data.0.incentive', 0)
            ->assertJsonPath('data.0.slab', null);
    }

    public function test_another_tenants_staff_cannot_receive_a_bonus(): void
    {
        $outsider = StaffProfile::factory()->create();
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('POST', '/incentives/bonuses', [
            'staff_profile_id' => $outsider->id,
            'amount' => 100,
            'reason' => 'x',
            'awarded_date' => '2026-06-01',
        ])->assertStatus(422)->assertJsonValidationErrors('staff_profile_id');
    }
}
