<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateInventoryCategoryApiRequest;
use App\Http\Requests\Inventory\StoreInventoryCategoryRequest;
use App\Http\Resources\Api\V1\InventoryCategoryResource;
use App\Models\InventoryCategory;
use App\Repositories\Contracts\InventoryCategoryRepositoryInterface;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryCategoriesController extends Controller
{
    public function __construct(
        private InventoryCategoryRepositoryInterface $categoryRepository,
        private InventoryService $inventoryService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('inventory.view'), 403);

        return response()->json([
            'data' => InventoryCategoryResource::collection($this->categoryRepository->getAllWithProductCounts()),
        ]);
    }

    public function store(StoreInventoryCategoryRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('inventory.create'), 403);

        $category = $this->inventoryService->createCategory($request->validated());

        return (new InventoryCategoryResource($category))->response()->setStatusCode(201);
    }

    public function update(UpdateInventoryCategoryApiRequest $request, string $subdomain, string $categoryId): InventoryCategoryResource
    {
        abort_unless($request->user()->can('inventory.edit'), 403);

        return new InventoryCategoryResource(
            $this->inventoryService->updateCategory($this->findCategory($categoryId), $request->validated()),
        );
    }

    public function destroy(Request $request, string $subdomain, string $categoryId): JsonResponse
    {
        abort_unless($request->user()->can('inventory.delete'), 403);

        $this->inventoryService->deleteCategory($this->findCategory($categoryId));

        return response()->json(['message' => 'Category removed.']);
    }

    private function findCategory(string $categoryId): InventoryCategory
    {
        $category = $this->categoryRepository->findById((int) $categoryId);

        abort_unless($category, 404);

        return $category;
    }
}
