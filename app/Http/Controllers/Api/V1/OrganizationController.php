<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;

class OrganizationController extends Controller
{
    public function __construct(private TenantContext $tenantContext) {}

    public function show(): JsonResponse
    {
        $tenant = $this->tenantContext->get();

        return response()->json([
            'name' => $tenant->name,
            'slug' => $tenant->slug,
            'logo' => $tenant->ui_logo,
        ]);
    }
}
