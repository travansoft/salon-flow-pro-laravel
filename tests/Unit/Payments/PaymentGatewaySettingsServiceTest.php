<?php

namespace Tests\Unit\Payments;

use App\Models\PaymentGateway;
use App\Repositories\Contracts\PaymentGatewayRepositoryInterface;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\SuperAdmin\PaymentGatewaySettingsService;
use App\Services\SuperAdmin\SuperAdminActivityLogger;
use DomainException;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class PaymentGatewaySettingsServiceTest extends TestCase
{
    private MockInterface $repository;

    private MockInterface $logger;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = Mockery::mock(PaymentGatewayRepositoryInterface::class);
        $this->logger = Mockery::mock(SuperAdminActivityLogger::class);
        $this->logger->shouldReceive('log')->andReturnNull();
    }

    private function service(): PaymentGatewaySettingsService
    {
        return new PaymentGatewaySettingsService(app(PaymentGatewayManager::class), $this->repository, $this->logger);
    }

    private function stored(array $credentials, bool $enabled = false): PaymentGateway
    {
        return new PaymentGateway(['code' => 'paytm', 'name' => 'Paytm', 'mode' => 'test', 'is_enabled' => $enabled, 'credentials' => $credentials]);
    }

    public function test_blank_secret_keeps_the_stored_merchant_key(): void
    {
        $gateway = $this->stored(['merchant_id' => 'OLD', 'merchant_key' => 'StoredKey1234567', 'website' => 'WEBSTAGING']);
        $this->repository->shouldReceive('ensureExists')->andReturn($gateway);
        $this->repository->shouldReceive('update')->once()->withArgs(function (PaymentGateway $model, array $data): bool {
            return $data['credentials']['merchant_key'] === 'StoredKey1234567'
                && $data['credentials']['merchant_id'] === 'NEWMID'
                && $data['mode'] === 'live';
        })->andReturn($gateway);

        $this->service()->save('paytm', 'live', ['merchant_id' => 'NEWMID', 'merchant_key' => '', 'website' => 'WEBSTAGING']);
    }

    public function test_submitted_secret_replaces_the_stored_one(): void
    {
        $gateway = $this->stored(['merchant_id' => 'M', 'merchant_key' => 'StoredKey1234567', 'website' => 'W']);
        $this->repository->shouldReceive('ensureExists')->andReturn($gateway);
        $this->repository->shouldReceive('update')->once()->withArgs(fn (PaymentGateway $m, array $data): bool => $data['credentials']['merchant_key'] === 'BrandNewKey12345')->andReturn($gateway);

        $this->service()->save('paytm', 'test', ['merchant_id' => 'M', 'merchant_key' => 'BrandNewKey12345', 'website' => 'W']);
    }

    public function test_saving_incomplete_credentials_switches_an_enabled_gateway_off(): void
    {
        $gateway = $this->stored(['merchant_id' => 'M', 'merchant_key' => 'K', 'website' => 'W'], enabled: true);
        $this->repository->shouldReceive('ensureExists')->andReturn($gateway);
        $this->repository->shouldReceive('update')->once()->withArgs(fn (PaymentGateway $m, array $data): bool => $data['is_enabled'] === false)->andReturn($gateway);

        $this->service()->save('paytm', 'test', ['merchant_id' => '', 'merchant_key' => '', 'website' => 'W']);
    }

    public function test_cannot_enable_a_gateway_without_credentials(): void
    {
        $this->repository->shouldReceive('ensureExists')->andReturn($this->stored([]));
        $this->repository->shouldReceive('update')->never();

        $this->expectException(DomainException::class);

        $this->service()->setEnabled('paytm', true);
    }

    public function test_can_enable_a_configured_gateway(): void
    {
        $gateway = $this->stored(['merchant_id' => 'M', 'merchant_key' => 'K', 'website' => 'W']);
        $this->repository->shouldReceive('ensureExists')->andReturn($gateway);
        $this->repository->shouldReceive('update')->once()->with($gateway, ['is_enabled' => true])->andReturn($gateway);

        $this->service()->setEnabled('paytm', true);
    }

    public function test_can_always_disable_a_gateway(): void
    {
        $gateway = $this->stored([], enabled: true);
        $this->repository->shouldReceive('ensureExists')->andReturn($gateway);
        $this->repository->shouldReceive('update')->once()->with($gateway, ['is_enabled' => false])->andReturn($gateway);

        $this->service()->setEnabled('paytm', false);
    }
}
