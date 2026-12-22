<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\ClientMembership;
use App\Models\MembershipPlan;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClientMembership>
 */
class ClientMembershipFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $tenant = Tenant::factory();

        return [
            'tenant_id' => $tenant,
            'client_id' => Client::factory()->for($tenant),
            'membership_plan_id' => MembershipPlan::factory()->for($tenant),
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addYear()->toDateString(),
            'fee_paid' => 1000,
        ];
    }
}
