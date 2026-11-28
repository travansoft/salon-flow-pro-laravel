<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceCategories\StoreServiceCategoryRequest;
use App\Http\Requests\ServiceCategories\UpdateServiceCategoryRequest;
use App\Http\Resources\Api\V1\ServiceCategoryResource;
use App\Models\ServiceCategory;
use App\Repositories\Contracts\ServiceCategoryRepositoryInterface;
use App\Services\BranchContext;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ServiceCategoriesController extends Controller
{
    public function __construct(
        private ServiceCategoryRepositoryInterface $categoryRepository,
        private TenantContext $tenantContext,
        private BranchContext $branchContext,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->can('services.view'), 403);

        return ServiceCategoryResource::collection($this->categoryRepository->getAll());
    }

    public function store(StoreServiceCategoryRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('services.create'), 403);

        $category = $this->categoryRepository->create([
            ...$request->validated(),
            'tenant_id' => $this->tenantContext->get()->id,
            'branch_id' => $this->branchContext->get()->id,
        ]);

        return (new ServiceCategoryResource($category->refresh()))->response()->setStatusCode(201);
    }

    public function update(UpdateServiceCategoryRequest $request, string $subdomain, ServiceCategory $category): ServiceCategoryResource
    {
        abort_unless($request->user()->can('services.edit'), 403);

        return new ServiceCategoryResource($this->categoryRepository->update($category, $request->validated()));
    }

    public function destroy(Request $request, string $subdomain, ServiceCategory $category): JsonResponse
    {
        abort_unless($request->user()->can('services.delete'), 403);

        $this->categoryRepository->delete($category);

        return response()->json(['message' => 'Category removed.']);
    }
}
