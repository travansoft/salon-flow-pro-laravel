<?php

namespace Tests\Regression\Api\Reports;

use App\Models\Bill;
use App\Models\Branch;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\TestCase;

class VoidedBillsExcludedFromDashboardFixTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase;

    public function test_voided_bills_do_not_count_toward_dashboard_revenue(): void
    {
        $this->setUpTenant();
        $this->branch = Branch::defaultForTenant($this->tenant->id);
        $this->seed(PermissionSeeder::class);
        $owner = User::factory()->for($this->tenant)->create();
        $owner->assignRole('Owner');
        $this->assignToBranch($owner);

        Bill::factory()->paid()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'total' => 400]);
        Bill::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'total' => 999, 'status' => Bill::StatusVoid]);

        $response = $this->actingAsApi($owner)->apiJson('GET', '/dashboard');

        $response->assertJsonPath('revenue', 400);
    }
}
