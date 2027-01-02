<?php

namespace App\Repositories\Eloquent;

use App\Models\ServiceTaxRate;
use App\Repositories\Contracts\ServiceTaxRateRepositoryInterface;

class ServiceTaxRateRepository implements ServiceTaxRateRepositoryInterface
{
    public function __construct(private ServiceTaxRate $model) {}

    /** @param array<string, mixed> $data */
    public function create(array $data): ServiceTaxRate
    {
        return $this->model->create($data);
    }

    public function delete(ServiceTaxRate $taxRate): bool
    {
        return (bool) $taxRate->delete();
    }
}
