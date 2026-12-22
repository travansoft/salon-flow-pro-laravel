<?php

namespace App\Rules;

use App\Models\Service;
use App\Models\StaffProfile;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class StaffEligibleForItem implements ValidationRule
{
    /** @param Closure(): ?int $serviceId resolves the billed service id lazily, null for manual lines */
    public function __construct(private Closure $serviceId) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $staff = StaffProfile::query()->find($value);

        if (! $staff) {
            return;
        }

        if ($staff->is_owner && ! auth()->user()?->can('billing.assignOwner')) {
            $fail('The selected staff member is not eligible to perform this service.');

            return;
        }

        $serviceId = ($this->serviceId)();
        $service = $serviceId ? Service::query()->find($serviceId) : null;

        if (! self::permits($service, (int) $value)) {
            $fail('The selected staff member is not eligible to perform this service.');
        }
    }

    public static function permits(?Service $service, int $staffProfileId): bool
    {
        if ($service === null || ! $service->restrict_staff) {
            return true;
        }

        if (StaffProfile::query()->whereKey($staffProfileId)->where('is_owner', true)->exists()) {
            return true;
        }

        return $service->staff()->where('staff_profiles.id', $staffProfileId)->exists();
    }
}
