<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Registration\RegisterSalonRequest;
use App\Services\PlanCatalogService;
use App\Services\SalonRegistrationService;
use App\Services\TenantProvisioningService;
use Illuminate\Http\JsonResponse;

class RegistrationController extends Controller
{
    public function __construct(
        private SalonRegistrationService $registration,
        private TenantProvisioningService $provisioning,
    ) {}

    public function store(RegisterSalonRequest $request): JsonResponse
    {
        $data = $request->salonData();

        $slug = $request->isBot()
            ? $this->provisioning->uniqueIdentifier($data['salon_name'])
            : $this->registration->register($data)->slug;

        return response()->json([
            'message' => 'Check your email to confirm your address and activate your account.',
            'slug' => $slug,
            'email' => $data['email'],
        ], 201);
    }

    public function plans(PlanCatalogService $catalog): JsonResponse
    {
        return response()->json($catalog->publicListing());
    }
}
