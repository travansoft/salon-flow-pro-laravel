<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\StoreDesignationRequest;
use App\Http\Requests\Staff\UpdateDesignationRequest;
use App\Http\Resources\Api\V1\DesignationResource;
use App\Models\Designation;
use App\Repositories\Contracts\DesignationRepositoryInterface;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DesignationsController extends Controller
{
    public function __construct(
        private DesignationRepositoryInterface $designationRepository,
        private TenantContext $tenantContext,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->can('staff.view'), 403);

        return DesignationResource::collection($this->designationRepository->getAll());
    }

    public function store(StoreDesignationRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('staff.create'), 403);

        $designation = $this->designationRepository->create([
            ...$request->validated(),
            'tenant_id' => $this->tenantContext->get()->id,
        ]);

        return (new DesignationResource($designation->refresh()))->response()->setStatusCode(201);
    }

    public function update(UpdateDesignationRequest $request, string $subdomain, Designation $designation): DesignationResource
    {
        abort_unless($request->user()->can('staff.edit'), 403);

        return new DesignationResource($this->designationRepository->update($designation, $request->validated()));
    }

    public function destroy(Request $request, string $subdomain, Designation $designation): JsonResponse
    {
        abort_unless($request->user()->can('staff.delete'), 403);

        $this->designationRepository->delete($designation);

        return response()->json(['message' => 'Designation removed.']);
    }
}
