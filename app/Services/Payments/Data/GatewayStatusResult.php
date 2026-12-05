<?php

namespace App\Services\Payments\Data;

use App\Enums\GatewayTransactionStatus;

final class GatewayStatusResult
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public readonly ?GatewayTransactionStatus $status,
        public readonly ?string $gatewayTxnId,
        public readonly ?string $bankTxnId,
        public readonly ?string $paymentMode,
        public readonly ?float $amount,
        public readonly ?string $code,
        public readonly ?string $message,
        public readonly array $raw,
    ) {}
}
