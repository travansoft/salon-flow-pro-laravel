<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Branches\StoreBranchRequest;
use App\Http\Requests\Branches\UpdateBranchRequest;
use App\Http\Resources\Api\V1\BranchResource;
use App\Models\Branch;
use App\Repositories\Contracts\BranchRepositoryInterface;
use App\Services\BranchService;
use App\Services\TenantContext;
use App\Services\TenantLimits;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BranchesController extends Controller
{
    public function __construct(
        private BranchRepositoryInterface $branchRepository,
        private BranchService $branchService,
        private TenantContext $tenantContext,
        private TenantLimits $tenantLimits,
    ) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('branches.view'), 403);

        $tenant = $this->tenantContext->get();

        $branches = $request->boolean('include_inactive')
            ? $this->branchRepository->getAll()
            : $this->branchRepository->getActive();

        return response()->json([
            'data' => BranchResource::collection($branches)->resolve($request),
            'meta' => [
                'active_branch_count' => $this->tenantLimits->activeBranchCount($tenant),
                'branch_limit' => $tenant->branchLimit(),
            ],
        ]);
    }

    public function show(Request $request, string $subdomain, Branch $branch): JsonResponse
    {
        abort_unless($request->user()->can('branches.view'), 403);

        return response()->json(['data' => (new BranchResource($branch))->resolve($request)]);
    }

    public function store(StoreBranchRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('branches.create'), 403);

        $branch = $this->branchService->create($request->validated());

        return response()->json(['data' => (new BranchResource($branch))->resolve($request)], 201);
    }

    public function update(UpdateBranchRequest $request, string $subdomain, Branch $branch): JsonResponse
    {
        abort_unless($request->user()->can('branches.edit'), 403);

        $branch = $this->branchService->update($branch, $request->validated());

        return response()->json(['data' => (new BranchResource($branch))->resolve($request)]);
    }

    public function destroy(Request $request, string $subdomain, Branch $branch): JsonResponse
    {
        abort_unless($request->user()->can('branches.delete'), 403);

        $this->branchService->deactivate($branch);

        return response()->json(['message' => 'Branch disabled.']);
    }
}
