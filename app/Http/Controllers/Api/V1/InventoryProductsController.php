<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateInventoryProductRequest;
use App\Http\Requests\Inventory\StoreProductRequest;
use App\Http\Resources\Api\V1\InventoryProductResource;
use App\Http\Resources\Api\V1\InventoryStockAdjustmentResource;
use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\StockAdjustmentRepositoryInterface;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryProductsController extends Controller
{
    public function __construct(
        private ProductRepositoryInterface $productRepository,
        private StockAdjustmentRepositoryInterface $adjustmentRepository,
        private InventoryService $inventoryService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('inventory.view'), 403);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:active,inactive'],
            'low_stock' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $products = $this->productRepository->paginateFiltered(
            [...$filters, 'low_stock' => $request->boolean('low_stock')],
            (int) ($filters['per_page'] ?? 20),
        );

        return response()->json([
            'data' => InventoryProductResource::collection($products->getCollection()),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function show(Request $request, string $subdomain, string $productId): JsonResponse
    {
        abort_unless($request->user()->can('inventory.view'), 403);

        $product = $this->findProduct($productId)->load('category');

        return response()->json([
            'data' => new InventoryProductResource($product),
            'history' => InventoryStockAdjustmentResource::collection(
                $this->adjustmentRepository->getForProduct($product)->take(50),
            ),
        ]);
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('inventory.create'), 403);

        $product = $this->inventoryService->createProduct($request->validated());

        return (new InventoryProductResource($product->load('category')))->response()->setStatusCode(201);
    }

    public function update(UpdateInventoryProductRequest $request, string $subdomain, string $productId): InventoryProductResource
    {
        abort_unless($request->user()->can('inventory.edit'), 403);

        $product = $this->inventoryService->updateProduct($this->findProduct($productId), $request->validated());

        return new InventoryProductResource($product->load('category'));
    }

    public function destroy(Request $request, string $subdomain, string $productId): JsonResponse
    {
        abort_unless($request->user()->can('inventory.delete'), 403);

        $this->inventoryService->deleteProduct($this->findProduct($productId));

        return response()->json(['message' => 'Product removed.']);
    }

    private function findProduct(string $productId): Product
    {
        $product = $this->productRepository->findById((int) $productId);

        abort_unless($product, 404);

        return $product;
    }
}
