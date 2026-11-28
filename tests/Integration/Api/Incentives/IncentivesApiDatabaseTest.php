<?php

namespace Tests\Integration\Api\Incentives;

use App\Models\StaffProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\CreatesApiUsers;
use Tests\Concerns\MakesApiRequests;
use Tests\TestCase;

class IncentivesApiDatabaseTest extends TestCase
{
    use ActsAsTenant, CreatesApiUsers, MakesApiRequests, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpApiTenant();
        $this->actingAsApi($this->userWithRole('Owner'));
    }

    public function test_bonus_is_stored_with_tenant_branch_and_awarding_user(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);

        $id = $this->apiJson('POST', '/incentives/bonuses', [
            'staff_profile_id' => $staff->id,
            'amount' => 400,
            'reason' => 'Great month',
            'awarded_date' => '2026-06-20',
        ])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('staff_incentives', [
            'id' => $id,
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'staff_profile_id' => $staff->id,
            'amount' => 400,
        ]);
        $this->assertNotNull(DB::table('staff_incentives')->where('id', $id)->value('awarded_by'));
    }

    public function test_targets_are_upserted_per_staff_month_and_type(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->apiJson('POST', '/incentives/targets', ['month' => '2026-06', 'targets' => [$staff->id => 1000]])->assertOk();
        $this->apiJson('POST', '/incentives/targets', ['month' => '2026-06', 'targets' => [$staff->id => 2000]])->assertOk();
        $this->apiJson('POST', '/incentives/targets', ['month' => '2026-06', 'type' => 'product', 'targets' => [$staff->id => 500]])->assertOk();

        $this->assertDatabaseCount('staff_targets', 2);
        $this->assertDatabaseHas('staff_targets', ['staff_profile_id' => $staff->id, 'type' => 'service', 'target_amount' => 2000]);
        $this->assertDatabaseHas('staff_targets', ['staff_profile_id' => $staff->id, 'type' => 'product', 'target_amount' => 500]);
    }

    public function test_settings_update_is_persisted(): void
    {
        $this->apiJson('PUT', '/incentives/settings', ['servicing_share_percent' => 55, 'referring_share_percent' => 45])->assertOk();

        $this->assertDatabaseHas('incentive_settings', [
            'tenant_id' => $this->tenant->id,
            'servicing_share_percent' => 55,
            'referring_share_percent' => 45,
        ]);
    }

    public function test_slab_is_created_and_removed_for_tenant(): void
    {
        $id = $this->apiJson('POST', '/incentives/slabs', ['min_achievement_percent' => 250, 'incentive_percent' => 12])->json('data.id');

        $this->assertDatabaseHas('incentive_slabs', ['id' => $id, 'tenant_id' => $this->tenant->id, 'min_achievement_percent' => 250]);

        $this->apiJson('DELETE', "/incentives/slabs/{$id}")->assertOk();

        $this->assertDatabaseMissing('incentive_slabs', ['id' => $id]);
    }
}
