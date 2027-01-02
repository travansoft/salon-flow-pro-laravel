<?php

namespace App\Repositories\Contracts;

use App\Models\AccountEmailChange;
use Illuminate\Database\Eloquent\Collection;

interface AccountEmailChangeRepositoryInterface
{
    /** @param array<string, mixed> $data */
    public function create(array $data): AccountEmailChange;

    /** @return Collection<int, AccountEmailChange> */
    public function getForUser(int $tenantId, int $userId): Collection;
}
