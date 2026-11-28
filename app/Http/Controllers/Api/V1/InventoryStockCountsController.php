<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RecordStockCountsRequest;
use App\Http\Resources\Api\V1\InventoryProductResource;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\StockAdjustmentRepositoryInterface;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryStockCountsController extends Controller
{
    public function __construct(
        private ProductRepositoryInterface $productRepository,
        private StockAdjustmentRepositoryInterface $adjustmentRepository,
        private InventoryService $inventoryService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('inventory.view'), 403);

        $products = $this->productRepository->getActive();
        $stats = $this->adjustmentRepository->getCountStats($products->pluck('id')->all());

        return response()->json([
            'data' => $products->map(fn ($product): array => [
                ...(new InventoryProductResource($product))->resolve(),
                'last_counted_at' => $stats[$product->id]['last_counted_at'] ?? null,
                'usage_since_count' => (float) ($stats[$product->id]['usage_since_count'] ?? 0),
            ])->values(),
        ]);
    }

    public function store(RecordStockCountsRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('inventory.edit'), 403);

        $products = $this->inventoryService->recordCounts($request->validated('counts'), $request->user()->id);

        return response()->json([
            'message' => 'Stock counts saved.',
            'data' => InventoryProductResource::collection(collect($products)),
        ]);
    }
}
