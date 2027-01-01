<?php

namespace App\Services;

use App\Models\Service;
use App\Models\ServiceTaxRate;
use App\Repositories\Contracts\ServiceTaxRateRepositoryInterface;

class ServiceTaxRateService
{
    public function __construct(private ServiceTaxRateRepositoryInterface $taxRates) {}

    public function schedule(Service $service, string $taxRate, string $effectiveFrom, int $createdBy): ServiceTaxRate
    {
        return $this->taxRates->create([
            'tenant_id' => $service->tenant_id,
            'branch_id' => $service->branch_id,
            'service_id' => $service->id,
            'tax_rate' => $taxRate,
            'effective_from' => $effectiveFrom,
            'created_by' => $createdBy,
        ]);
    }

    public function remove(ServiceTaxRate $taxRate): bool
    {
        return $this->taxRates->delete($taxRate);
    }
}
