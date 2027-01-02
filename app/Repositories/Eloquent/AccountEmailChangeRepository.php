<?php

namespace App\Repositories\Eloquent;

use App\Models\AccountEmailChange;
use App\Repositories\Contracts\AccountEmailChangeRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class AccountEmailChangeRepository implements AccountEmailChangeRepositoryInterface
{
    public function __construct(private AccountEmailChange $model) {}

    /** @param array<string, mixed> $data */
    public function create(array $data): AccountEmailChange
    {
        return $this->model->create($data);
    }

    /** @return Collection<int, AccountEmailChange> */
    public function getForUser(int $tenantId, int $userId): Collection
    {
        return $this->model->where('tenant_id', $tenantId)->where('user_id', $userId)->latest('id')->get();
    }
}
