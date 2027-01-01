<?php

namespace App\Repositories\Contracts;

use App\Models\ServiceTaxRate;

interface ServiceTaxRateRepositoryInterface
{
    /** @param array<string, mixed> $data */
    public function create(array $data): ServiceTaxRate;

    public function delete(ServiceTaxRate $taxRate): bool;
}
