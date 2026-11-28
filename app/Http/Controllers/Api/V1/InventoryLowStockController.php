<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\InventoryProductResource;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\StockAdjustmentRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryLowStockController extends Controller
{
    public function __construct(
        private ProductRepositoryInterface $productRepository,
        private StockAdjustmentRepositoryInterface $adjustmentRepository,
    ) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('inventory.view'), 403);

        $categoryId = $request->integer('category_id') ?: null;

        $products = $this->productRepository->getLowStock();

        if ($categoryId) {
            $products = $products->where('category_id', $categoryId)->values();
        }

        $stats = $this->adjustmentRepository->getCountStats($products->pluck('id')->all());

        return response()->json([
            'data' => $products->map(fn ($product): array => [
                ...(new InventoryProductResource($product))->resolve(),
                'last_counted_at' => $stats[$product->id]['last_counted_at'] ?? null,
                'usage_since_count' => (float) ($stats[$product->id]['usage_since_count'] ?? 0),
            ])->values(),
        ]);
    }
}
