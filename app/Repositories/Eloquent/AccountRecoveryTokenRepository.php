<?php

namespace App\Repositories\Eloquent;

use App\Models\AccountRecoveryToken;
use App\Repositories\Contracts\AccountRecoveryTokenRepositoryInterface;

class AccountRecoveryTokenRepository implements AccountRecoveryTokenRepositoryInterface
{
    public function __construct(private AccountRecoveryToken $model) {}

    /** @param array<string, mixed> $data */
    public function create(array $data): AccountRecoveryToken
    {
        return $this->model->create($data);
    }

    public function findByHash(string $hash): ?AccountRecoveryToken
    {
        return $this->model->where('token_hash', $hash)->first();
    }

    public function findById(int $id): ?AccountRecoveryToken
    {
        return $this->model->find($id);
    }

    public function findByIdForUpdate(int $id): ?AccountRecoveryToken
    {
        return $this->model->newQuery()->lockForUpdate()->find($id);
    }

    public function cancelOpenForUser(int $userId): void
    {
        $this->model->where('user_id', $userId)
            ->whereNull('used_at')
            ->whereNull('cancelled_at')
            ->update(['cancelled_at' => now()]);
    }

    public function markUsed(AccountRecoveryToken $token): void
    {
        $token->update(['used_at' => now()]);
    }
}
