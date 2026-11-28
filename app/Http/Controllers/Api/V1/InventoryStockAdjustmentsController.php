<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\AdjustStockRequest;
use App\Http\Resources\Api\V1\InventoryProductResource;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Services\InventoryService;

class InventoryStockAdjustmentsController extends Controller
{
    public function __construct(
        private ProductRepositoryInterface $productRepository,
        private InventoryService $inventoryService,
    ) {}

    public function store(AdjustStockRequest $request, string $subdomain, string $productId): InventoryProductResource
    {
        abort_unless($request->user()->can('inventory.edit'), 403);

        $product = $this->productRepository->findById((int) $productId);

        abort_unless($product, 404);

        $type = StockMovementType::tryFrom((string) $request->validated('type')) ?? StockMovementType::Manual;

        $product = $type === StockMovementType::Manual
            ? $this->inventoryService->adjustStock(
                $product,
                (float) $request->validated('quantity_delta'),
                $request->validated('reason'),
                $request->user()->id,
            )
            : $this->inventoryService->writeOffStock(
                $product,
                (float) $request->validated('quantity_delta'),
                $type,
                $request->validated('reason'),
                $request->user()->id,
            );

        return new InventoryProductResource($product->load('category'));
    }
}
