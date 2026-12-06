<?php

namespace Tests\Unit\Payments;

use App\Services\Payments\Exceptions\GatewayException;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Payments\PaytmGateway;
use Tests\TestCase;

class PaymentGatewayManagerTest extends TestCase
{
    public function test_resolves_the_paytm_driver_by_code(): void
    {
        $manager = app(PaymentGatewayManager::class);

        $this->assertInstanceOf(PaytmGateway::class, $manager->driver('paytm'));
        $this->assertTrue($manager->supports('paytm'));
        $this->assertCount(1, $manager->all());
    }

    public function test_unknown_code_is_rejected(): void
    {
        $manager = app(PaymentGatewayManager::class);

        $this->assertFalse($manager->supports('razorpay'));

        $this->expectException(GatewayException::class);

        $manager->driver('razorpay');
    }
}
