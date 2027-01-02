<?php

namespace Tests\Regression\Incentive;

use App\Models\StaffProfile;
use App\Models\StaffTarget;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\CreatesIncentiveBills;
use Tests\TestCase;

/**
 * Bug: 99.6% of target was shown as 100% while the incentive stayed on the
 * lower slab.
 */
class AchievementNoLongerRoundsUpToTheNextSlabFixTest extends TestCase
{
    use ActsAsTenant, CreatesIncentiveBills, RefreshDatabase;

    /** @return array<string, array{string, string, string}> */
    public static function slabBoundaries(): array
    {
        return [
            'just under 80' => ['79999', '79.9%', '—'],
            'at 79.9' => ['79900', '79.9%', '—'],
            'at 80' => ['80000', '80.0%', '₹2,400.00'],
            'at 99.9' => ['99900', '99.9%', '₹3,996.00'],
            'just under 100' => ['99999', '99.9%', '₹3,999.96'],
            'at 100' => ['100000', '100.0%', '₹5,000.00'],
        ];
    }

    #[DataProvider('slabBoundaries')]
    public function test_percent_is_cut_and_slab_uses_the_exact_value(string $billed, string $percent, string $incentive): void
    {
        $this->setUpTenant();
        $this->seed(PermissionSeeder::class);
        $this->useTenantAndBranchContext();
        $owner = User::factory()->for($this->tenant)->create();
        $owner->assignRole('Owner');
        $this->assignToBranch($owner);
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        StaffTarget::factory()->create([
            'tenant_id' => $this->tenant->id,
            'staff_profile_id' => $staff->id,
            'month' => '2026-06-01',
            'target_amount' => 100000,
        ]);
        $this->billWithLine($billed, $staff);

        $response = $this->actingAs($owner)->getFromTenant('/incentive-progress?month=2026-06');

        $response->assertOk()->assertSee($percent);

        if ($incentive !== '—') {
            $response->assertSee($incentive);
        }
    }
}
