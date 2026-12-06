<?php

namespace App\Services\Payments\Data;

use App\Enums\GatewayRefundStatus;

final class GatewayRefundResult
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public readonly ?GatewayRefundStatus $status,
        public readonly ?string $gatewayRefundId,
        public readonly ?string $message,
        public readonly array $raw,
    ) {}
}
