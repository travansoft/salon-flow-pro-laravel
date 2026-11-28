<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\StoreStaffRequest;
use App\Http\Requests\Staff\UpdateStaffRequest;
use App\Http\Resources\Api\V1\DesignationResource;
use App\Http\Resources\Api\V1\StaffResource;
use App\Models\StaffProfile;
use App\Repositories\Contracts\BranchRepositoryInterface;
use App\Repositories\Contracts\DesignationRepositoryInterface;
use App\Repositories\Contracts\RoleRepositoryInterface;
use App\Repositories\Contracts\ServiceRepositoryInterface;
use App\Repositories\Contracts\StaffProfileRepositoryInterface;
use App\Services\StaffService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StaffController extends Controller
{
    public function __construct(
        private StaffProfileRepositoryInterface $staffProfileRepository,
        private DesignationRepositoryInterface $designationRepository,
        private ServiceRepositoryInterface $serviceRepository,
        private BranchRepositoryInterface $branchRepository,
        private RoleRepositoryInterface $roleRepository,
        private TenantContext $tenantContext,
        private StaffService $staffService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->can('staff.view'), 403);

        return StaffResource::collection($this->staffProfileRepository->getActive()->load(['designation', 'user'])->sortBy('name')->values());
    }

    public function options(Request $request): JsonResponse
    {
        abort_unless($request->user()->canAny(['staff.create', 'staff.edit']), 403);

        return response()->json([
            'designations' => DesignationResource::collection($this->designationRepository->getActive())->resolve($request),
            'roles' => $this->roleRepository->getAssignableByTenant($this->tenantContext->get()->id)->pluck('name')->values(),
            'services' => $this->serviceRepository->getActive()->map(fn ($service): array => [
                'id' => $service->id,
                'name' => $service->name,
            ])->values(),
            'branches' => $this->branchRepository->getActive()->map(fn ($branch): array => [
                'id' => $branch->id,
                'name' => $branch->name,
            ])->values(),
            'managers' => $this->staffProfileRepository->getActive()->map(fn (StaffProfile $staff): array => [
                'id' => $staff->id,
                'name' => $staff->name,
            ])->values(),
        ]);
    }

    public function show(Request $request, string $subdomain, StaffProfile $staff): StaffResource
    {
        abort_unless($request->user()->can('staff.view'), 403);

        return new StaffResource($staff->load(['designation', 'user', 'reportingManager', 'services']));
    }

    public function store(StoreStaffRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('staff.create'), 403);

        $staff = $this->staffService->create($request->validated());

        return (new StaffResource($staff->load(['designation', 'user', 'reportingManager', 'services'])))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateStaffRequest $request, string $subdomain, StaffProfile $staff): StaffResource
    {
        abort_unless($request->user()->can('staff.edit'), 403);

        $staff = $this->staffService->update($staff, $request->validated());

        return new StaffResource($staff->load(['designation', 'user', 'reportingManager', 'services']));
    }

    public function destroy(Request $request, string $subdomain, StaffProfile $staff): JsonResponse
    {
        abort_unless($request->user()->can('staff.delete'), 403);

        $this->staffProfileRepository->delete($staff);

        return response()->json(['message' => 'Staff member removed.']);
    }
}
