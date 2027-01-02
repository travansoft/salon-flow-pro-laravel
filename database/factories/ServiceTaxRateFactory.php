<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\ServiceTaxRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceTaxRate>
 */
class ServiceTaxRateFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'tenant_id' => fn (array $attributes) => Service::withoutGlobalScopes()->find($attributes['service_id'])->tenant_id,
            'branch_id' => fn (array $attributes) => Service::withoutGlobalScopes()->find($attributes['service_id'])->branch_id,
            'tax_rate' => 5,
            'effective_from' => now()->toDateString(),
            'created_by' => null,
        ];
    }
}
