<?php

namespace App\Http\Resources\Api\V1;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class ManagedUserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'roles' => $this->getRoleNames()->values(),
            'branch_ids' => $this->branches->pluck('id')->values(),
            'branches' => $this->branches->map(fn ($branch): array => ['id' => $branch->id, 'name' => $branch->name])->values(),
            'login_enabled' => $this->isLoginEnabled(),
            'is_self' => $this->is($request->user()),
        ];
    }
}
