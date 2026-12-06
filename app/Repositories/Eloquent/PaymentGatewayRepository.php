<?php

namespace App\Repositories\Eloquent;

use App\Models\PaymentGateway;
use App\Repositories\Contracts\PaymentGatewayRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class PaymentGatewayRepository implements PaymentGatewayRepositoryInterface
{
    public function __construct(private PaymentGateway $model) {}

    /** @return Collection<int, PaymentGateway> */
    public function all(): Collection
    {
        return $this->model->orderBy('name')->get();
    }

    /** @return Collection<int, PaymentGateway> */
    public function enabled(): Collection
    {
        return $this->model->where('is_enabled', true)->orderBy('name')->get();
    }

    public function findByCode(string $code): ?PaymentGateway
    {
        return $this->model->where('code', $code)->first();
    }

    public function ensureExists(string $code, string $name): PaymentGateway
    {
        return $this->model->firstOrCreate(['code' => $code], ['name' => $name, 'is_enabled' => false, 'mode' => 'test']);
    }

    /** @param array<string, mixed> $data */
    public function update(PaymentGateway $gateway, array $data): PaymentGateway
    {
        $gateway->update($data);

        return $gateway->refresh();
    }
}
