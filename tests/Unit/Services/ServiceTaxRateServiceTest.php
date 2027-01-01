<?php

namespace Tests\Unit\Services;

use App\Models\Service;
use App\Models\ServiceTaxRate;
use App\Repositories\Contracts\ServiceTaxRateRepositoryInterface;
use App\Services\ServiceTaxRateService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Mockery;
use Tests\TestCase;

class ServiceTaxRateServiceTest extends TestCase
{
    public function test_schedule_stores_the_rate_against_the_items_salon_and_branch(): void
    {
        $service = (new Service)->forceFill(['id' => 7, 'tenant_id' => 2, 'branch_id' => 3]);
        $repository = Mockery::mock(ServiceTaxRateRepositoryInterface::class);
        $repository->shouldReceive('create')->once()->with([
            'tenant_id' => 2,
            'branch_id' => 3,
            'service_id' => 7,
            'tax_rate' => '5',
            'effective_from' => '2027-04-01',
            'created_by' => 9,
        ])->andReturn(new ServiceTaxRate);

        (new ServiceTaxRateService($repository))->schedule($service, '5', '2027-04-01', 9);
    }

    public function test_the_rate_in_force_depends_on_the_date(): void
    {
        $service = (new Service)->forceFill(['tax_rate' => '18.00']);
        $service->setRelation('taxRates', new Collection([
            new ServiceTaxRate(['tax_rate' => 12, 'effective_from' => '2027-07-01']),
            new ServiceTaxRate(['tax_rate' => 5, 'effective_from' => '2027-04-01']),
        ]));

        $this->assertSame('18.00', $service->effectiveTaxRate(5, Carbon::parse('2027-03-31')));
        $this->assertSame('5.00', $service->effectiveTaxRate(18, Carbon::parse('2027-04-01')));
        $this->assertSame('5.00', $service->effectiveTaxRate(18, Carbon::parse('2027-06-30')));
        $this->assertSame('12.00', $service->effectiveTaxRate(18, Carbon::parse('2027-07-01')));
    }

    public function test_the_salon_default_applies_without_an_own_or_dated_rate(): void
    {
        $service = new Service;
        $service->setRelation('taxRates', new Collection);

        $this->assertSame('5', $service->effectiveTaxRate(5));
    }
}
