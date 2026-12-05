<?php

namespace App\Services\Payments;

use App\Services\Payments\Contracts\PaymentGatewayDriver;
use App\Services\Payments\Exceptions\GatewayException;
use Illuminate\Contracts\Container\Container;

class PaymentGatewayManager
{
    /** @var array<string, class-string<PaymentGatewayDriver>> */
    private const Drivers = [
        PaytmGateway::Code => PaytmGateway::class,
    ];

    public function __construct(private Container $container) {}

    public function driver(string $code): PaymentGatewayDriver
    {
        if (! isset(self::Drivers[$code])) {
            throw new GatewayException("Unknown payment gateway \"{$code}\".");
        }

        return $this->container->make(self::Drivers[$code]);
    }

    public function supports(string $code): bool
    {
        return isset(self::Drivers[$code]);
    }

    /** @return array<int, PaymentGatewayDriver> */
    public function all(): array
    {
        return array_map(fn (string $class): PaymentGatewayDriver => $this->container->make($class), array_values(self::Drivers));
    }
}
