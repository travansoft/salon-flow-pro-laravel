<?php

namespace App\Services\Payments\Contracts;

use App\Models\GatewayRefund;
use App\Models\GatewayTransaction;
use App\Models\PaymentGateway;
use App\Services\Payments\Data\CheckoutSession;
use App\Services\Payments\Data\GatewayRefundResult;
use App\Services\Payments\Data\GatewayStatusResult;
use App\Services\Payments\Exceptions\GatewayException;

interface PaymentGatewayDriver
{
    public function code(): string;

    public function label(): string;

    /**
     * @return array<int, array{key: string, label: string, secret: bool, required: bool, help: ?string}>
     */
    public function credentialFields(): array;

    /** @param array<string, mixed> $credentials */
    public function hasRequiredCredentials(array $credentials): bool;

    /** @throws GatewayException */
    public function initiate(PaymentGateway $gateway, GatewayTransaction $transaction, string $callbackUrl, string $customerId): CheckoutSession;

    /** @throws GatewayException */
    public function fetchStatus(PaymentGateway $gateway, GatewayTransaction $transaction): GatewayStatusResult;

    /** @throws GatewayException */
    public function refund(PaymentGateway $gateway, GatewayTransaction $transaction, GatewayRefund $refund): GatewayRefundResult;

    /** @throws GatewayException */
    public function fetchRefundStatus(PaymentGateway $gateway, GatewayTransaction $transaction, GatewayRefund $refund): GatewayRefundResult;

    /** @param array<string, mixed> $payload */
    public function verifyNotification(PaymentGateway $gateway, array $payload): bool;

    /** @param array<string, mixed> $payload */
    public function orderIdFrom(array $payload): ?string;
}
