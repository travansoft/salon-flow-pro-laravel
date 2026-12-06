<?php

namespace App\Services\Payments\Data;

final class CheckoutSession
{
    /** @param array<string, mixed> $data */
    public function __construct(
        public readonly string $view,
        public readonly array $data,
    ) {}
}
