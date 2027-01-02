<?php

namespace Tests\Regression\Billing;

use App\Models\Client;
use App\Models\ClientMembership;
use App\Models\MembershipPlan;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

/**
 * Bug: the New bill page showed the full price for a member, while the saved
 * bill had the membership discount applied.
 */
class NewBillTotalNoLongerIgnoresMembershipFixTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    public function test_screen_total_includes_the_membership_discount(): void
    {
        $this->setUpTenant();
        $this->seed(PermissionSeeder::class);
        $owner = User::factory()->for($this->tenant)->create();
        $owner->assignRole('Owner');
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id, 'price' => 1000]);
        $plan = MembershipPlan::factory()->create(['tenant_id' => $this->tenant->id, 'discount_percent' => 15]);
        $membership = ClientMembership::factory()->create([
            'tenant_id' => $this->tenant->id,
            'client_id' => Client::factory()->create(['tenant_id' => $this->tenant->id])->id,
            'membership_plan_id' => $plan->id,
            'starts_on' => now()->subMonth()->toDateString(),
            'ends_on' => now()->addMonth()->toDateString(),
        ]);

        $this->actingAs($owner)->postJson($this->tenantUrl('/bills/preview'), [
            'client_id' => $membership->client_id,
            'items' => [['service_id' => $service->id]],
        ])->assertOk()->assertJson(['total' => '850.00', 'discount_amount' => '150.00']);
    }
}
