<?php

namespace Tests\Regression\Billing;

use App\Models\Client;
use App\Models\Service;
use App\Models\ServiceTaxRate;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\CreatesEligibleStaff;
use Tests\TestCase;

class BackdatedBillNoLongerTakesTodaysGstRateFixTest extends TestCase
{
    use ActsAsTenant, CreatesEligibleStaff, RefreshDatabase;

    public function test_backfilled_bill_takes_the_rate_of_its_own_date(): void
    {
        $this->setUpTenant();
        $this->seed(PermissionSeeder::class);
        $owner = User::factory()->for($this->tenant)->create();
        $owner->assignRole('Owner');
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id, 'tax_rate' => 18]);
        ServiceTaxRate::factory()->create(['service_id' => $service->id, 'tax_rate' => 5, 'effective_from' => '2026-06-01']);

        $this->actingAs($owner)->postJson($this->tenantUrl('/bills/backfill'), [
            'bill_date' => '2026-01-10',
            'client_id' => Client::factory()->create(['tenant_id' => $this->tenant->id])->id,
            'items' => [
                ['description' => 'Haircut', 'service_id' => $service->id, 'staff_profile_id' => $this->eligibleStaffFor($service)->id, 'unit_price' => 500, 'tax_rate' => 5],
            ],
            'payment_method' => 'cash',
        ])->assertOk();

        $this->assertDatabaseHas('bill_line_items', ['service_id' => $service->id, 'tax_rate' => 18]);
    }
}
