<?php

namespace Tests\Regression\Reports;

use App\Enums\CatalogItemType;
use App\Models\StaffProfile;
use App\Models\StaffTarget;
use App\Services\TargetTrackerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\CreatesIncentiveBills;
use Tests\TestCase;

class TargetTrackerExportNoLongerWritesAmountsAsTextFixTest extends TestCase
{
    use ActsAsTenant, CreatesIncentiveBills, RefreshDatabase;

    public function test_exported_amounts_are_numbers(): void
    {
        $this->setUpTenant();
        $this->useTenantAndBranchContext();
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        StaffTarget::factory()->create(['tenant_id' => $this->tenant->id, 'staff_profile_id' => $staff->id, 'month' => '2026-06-01', 'target_amount' => 3000]);
        $this->billWithLine('1000', $staff);
        $service = app(TargetTrackerService::class);

        $tracker = $service->forMonth(Carbon::parse('2026-06-01'), null, CatalogItemType::Service);
        $rows = $service->exportRows($tracker['salon'], $tracker['staff']);

        $this->assertNotEmpty($rows);

        foreach ($rows as $row) {
            foreach (array_slice($row, 4, 5) as $amount) {
                $this->assertNotInstanceOf(\Stringable::class, $amount);
                $this->assertTrue($amount === null || is_float($amount), var_export($amount, true));
            }
        }
    }
}
