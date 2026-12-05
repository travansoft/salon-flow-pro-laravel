<?php

namespace App\Repositories\Contracts;

use App\Models\PaymentGateway;
use Illuminate\Database\Eloquent\Collection;

interface PaymentGatewayRepositoryInterface
{
    /** @return Collection<int, PaymentGateway> */
    public function all(): Collection;

    /** @return Collection<int, PaymentGateway> */
    public function enabled(): Collection;

    public function findByCode(string $code): ?PaymentGateway;

    public function ensureExists(string $code, string $name): PaymentGateway;

    /** @param array<string, mixed> $data */
    public function update(PaymentGateway $gateway, array $data): PaymentGateway;
}
