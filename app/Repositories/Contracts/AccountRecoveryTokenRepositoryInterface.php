<?php

namespace App\Repositories\Contracts;

use App\Models\AccountRecoveryToken;

interface AccountRecoveryTokenRepositoryInterface
{
    /** @param array<string, mixed> $data */
    public function create(array $data): AccountRecoveryToken;

    public function findByHash(string $hash): ?AccountRecoveryToken;

    public function findById(int $id): ?AccountRecoveryToken;

    public function findByIdForUpdate(int $id): ?AccountRecoveryToken;

    public function cancelOpenForUser(int $userId): void;

    public function markUsed(AccountRecoveryToken $token): void;
}
