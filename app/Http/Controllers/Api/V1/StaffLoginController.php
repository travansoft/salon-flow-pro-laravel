<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\StaffResource;
use App\Models\StaffProfile;
use App\Services\StaffService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class StaffLoginController extends Controller
{
    public function __construct(private StaffService $staffService) {}

    public function disable(Request $request, string $subdomain, StaffProfile $staff): StaffResource
    {
        abort_unless($request->user()->can('staff.edit'), 403);

        try {
            $staff = $this->staffService->disableLogin($staff);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['login' => $exception->getMessage()]);
        }

        return new StaffResource($staff->load(['designation', 'user']));
    }

    public function enable(Request $request, string $subdomain, StaffProfile $staff): StaffResource
    {
        abort_unless($request->user()->can('staff.edit'), 403);

        try {
            $staff = $this->staffService->enableLogin($staff);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['login' => $exception->getMessage()]);
        }

        return new StaffResource($staff->load(['designation', 'user']));
    }
}
