<?php

namespace Tests\Feature\Api\Incentives;

use App\Models\StaffIncentive;
use App\Models\StaffProfile;
use App\Models\StaffTarget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\CreatesApiUsers;
use Tests\Concerns\CreatesIncentiveBills;
use Tests\Concerns\MakesApiRequests;
use Tests\TestCase;

class IncentivesApiTest extends TestCase
{
    use ActsAsTenant, CreatesApiUsers, CreatesIncentiveBills, MakesApiRequests, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpApiTenant();
    }

    public function test_guest_gets_unauthorized(): void
    {
        $this->apiJson('GET', '/incentives/progress')->assertUnauthorized();
    }

    public function test_owner_sees_progress_with_slab_incentive_and_totals(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Rizwan Khan']);
        StaffTarget::factory()->create(['tenant_id' => $this->tenant->id, 'staff_profile_id' => $staff->id, 'month' => '2026-06-01', 'target_amount' => 100000]);
        $this->billWithLine('100000', $staff);
        $this->actingAsApi($this->userWithRole('Owner'));

        $response = $this->apiJson('GET', '/incentives/progress?month=2026-06');

        $response->assertOk()
            ->assertJsonPath('month', '2026-06')
            ->assertJsonPath('data.0.staff.name', 'Rizwan Khan')
            ->assertJsonPath('data.0.target', 100000)
            ->assertJsonPath('data.0.achieved', 100000)
            ->assertJsonPath('data.0.achievement_percent', 100);
        $this->assertGreaterThan(0, $response->json('data.0.incentive'));
        $this->assertSame($response->json('data.0.incentive'), $response->json('totals.incentive'));
        $this->assertNotEmpty($response->json('slabs'));
    }

    public function test_progress_detail_returns_credit_lines(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->billWithLine('5000', $staff);
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('GET', "/incentives/progress/{$staff->id}?month=2026-06")
            ->assertOk()
            ->assertJsonPath('credit_lines.0.role', 'servicing')
            ->assertJsonPath('credit_lines.0.credit', 5000);
    }

    public function test_progress_rejects_invalid_month(): void
    {
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('GET', '/incentives/progress?month=June')->assertStatus(422)->assertJsonValidationErrors('month');
    }

    public function test_targets_can_be_set_listed_cleared_and_copied(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('POST', '/incentives/targets', ['month' => '2026-06', 'targets' => [$staff->id => 50000]])
            ->assertOk()
            ->assertJsonPath('data.0.target', 50000);

        $this->apiJson('POST', '/incentives/targets/copy', ['from_month' => '2026-06', 'to_month' => '2026-07'])
            ->assertOk()
            ->assertJsonPath('copied', 1)
            ->assertJsonPath('data.0.target', 50000);

        $this->apiJson('POST', '/incentives/targets', ['month' => '2026-06', 'targets' => [$staff->id => null]])
            ->assertOk()
            ->assertJsonPath('data.0.target', null);

        $this->apiJson('GET', '/incentives/targets?month=2026-07')->assertJsonPath('data.0.target', 50000);
    }

    public function test_targets_reject_unknown_staff(): void
    {
        $other = StaffProfile::factory()->create();
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('POST', '/incentives/targets', ['month' => '2026-06', 'targets' => [$other->id => 100]])
            ->assertStatus(422)
            ->assertJsonValidationErrors('targets');
    }

    public function test_settings_and_slabs_management(): void
    {
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('GET', '/incentives/settings')
            ->assertOk()
            ->assertJsonPath('settings.servicing_share_percent', 70)
            ->assertJsonStructure(['slabs' => [['id', 'min_achievement_percent', 'incentive_percent']]]);

        $this->apiJson('PUT', '/incentives/settings', ['servicing_share_percent' => 60, 'referring_share_percent' => 40])
            ->assertOk()->assertJsonPath('settings.referring_share_percent', 40);

        $this->apiJson('PUT', '/incentives/settings', ['servicing_share_percent' => 60, 'referring_share_percent' => 50])
            ->assertStatus(422)->assertJsonValidationErrors('referring_share_percent');

        $slabId = $this->apiJson('POST', '/incentives/slabs', ['min_achievement_percent' => 333, 'incentive_percent' => 9])
            ->assertCreated()->json('data.id');
        $this->apiJson('POST', '/incentives/slabs', ['min_achievement_percent' => 333, 'incentive_percent' => 9])
            ->assertStatus(422)->assertJsonValidationErrors('min_achievement_percent');
        $this->apiJson('PUT', "/incentives/slabs/{$slabId}", ['min_achievement_percent' => 334, 'incentive_percent' => 10])
            ->assertOk()->assertJsonPath('data.incentive_percent', 10);
        $this->apiJson('DELETE', "/incentives/slabs/{$slabId}")->assertOk();
    }

    public function test_bonus_lifecycle(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->actingAsApi($this->userWithRole('Owner'));

        $id = $this->apiJson('POST', '/incentives/bonuses', [
            'staff_profile_id' => $staff->id,
            'amount' => 750,
            'reason' => 'Client praise',
            'awarded_date' => '2026-06-15',
        ])->assertCreated()->assertJsonPath('data.amount', 750)->json('data.id');

        $this->apiJson('GET', '/incentives/bonuses?month=2026-06')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('total', 750);

        $this->apiJson('PUT', "/incentives/bonuses/{$id}", [
            'staff_profile_id' => $staff->id,
            'amount' => 900,
            'reason' => 'Updated',
            'awarded_date' => '2026-06-15',
        ])->assertOk()->assertJsonPath('data.amount', 900);

        $this->apiJson('DELETE', "/incentives/bonuses/{$id}")->assertOk();
        $this->apiJson('GET', '/incentives/bonuses?month=2026-06')->assertJsonCount(0, 'data');
    }

    public function test_bonus_validates_input(): void
    {
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('POST', '/incentives/bonuses', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['staff_profile_id', 'amount', 'reason', 'awarded_date']);

        $this->apiJson('PUT', '/incentives/bonuses/999999', [])->assertNotFound();
    }

    public function test_stylist_sees_only_own_progress_and_bonuses_and_cannot_manage(): void
    {
        $stylist = $this->userWithRole('Stylist');
        $own = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id, 'user_id' => $stylist->id, 'name' => $stylist->name]);
        $colleague = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        StaffIncentive::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'staff_profile_id' => $own->id, 'awarded_date' => '2026-06-10']);
        StaffIncentive::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'staff_profile_id' => $colleague->id, 'awarded_date' => '2026-06-10']);
        $this->actingAsApi($stylist);

        $this->apiJson('GET', '/incentives/progress?month=2026-06')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.staff.id', $own->id);
        $this->apiJson('GET', '/incentives/bonuses?month=2026-06')->assertOk()->assertJsonCount(1, 'data');
        $this->apiJson('GET', "/incentives/progress/{$colleague->id}")->assertForbidden();
        $this->apiJson('GET', '/incentives/settings')->assertForbidden();
        $this->apiJson('GET', '/incentives/targets')->assertForbidden();
        $this->apiJson('POST', '/incentives/bonuses', [])->assertForbidden();
    }

    public function test_front_desk_without_incentive_permission_is_forbidden(): void
    {
        $this->actingAsApi($this->userWithRole('FrontDesk'));

        $this->apiJson('GET', '/incentives/progress')->assertForbidden();
        $this->apiJson('GET', '/incentives/bonuses')->assertForbidden();
    }
}
