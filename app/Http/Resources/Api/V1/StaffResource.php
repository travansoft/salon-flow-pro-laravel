<?php

namespace App\Http\Resources\Api\V1;

use App\Models\StaffProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StaffProfile */
class StaffResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $canSeeSensitive = $request->user()->can('staff.edit');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'is_active' => $this->is_active,
            'designation' => $this->designation ? ['id' => $this->designation->id, 'name' => $this->designation->name] : null,
            'has_login' => $this->hasLogin(),
            'login_enabled' => $this->hasLogin() && $this->user->isLoginEnabled(),
            'username' => $this->user?->username,
            'roles' => $this->when($this->hasLogin(), fn () => $this->user->getRoleNames()->values()),
            'branch_ids' => $this->when($this->hasLogin(), fn () => $this->user->branches()->pluck('branches.id')->values()),
            'employee_code' => $this->employee_code,
            'date_of_joining' => $this->date_of_joining?->toDateString(),
            'employment_type' => $this->employment_type,
            'reporting_manager' => $this->reportingManager ? ['id' => $this->reportingManager->id, 'name' => $this->reportingManager->name] : null,
            'date_of_birth' => $this->date_of_birth?->toDateString(),
            'gender' => $this->gender,
            'address' => $this->address,
            'emergency_contact_name' => $this->emergency_contact_name,
            'emergency_contact_phone' => $this->emergency_contact_phone,
            'base_salary' => $this->when($canSeeSensitive, fn () => $this->base_salary === null ? null : (float) $this->base_salary),
            'bank_account_number' => $this->when($canSeeSensitive, $this->bank_account_number),
            'bank_ifsc' => $this->when($canSeeSensitive, $this->bank_ifsc),
            'government_id_number' => $this->when($canSeeSensitive, $this->government_id_number),
            'services' => $this->whenLoaded('services', fn () => $this->services->map(fn ($service): array => ['id' => $service->id, 'name' => $service->name])->values()),
        ];
    }
}
