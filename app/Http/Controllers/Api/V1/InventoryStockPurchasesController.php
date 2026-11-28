<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RecordPurchasesRequest;
use App\Http\Resources\Api\V1\InventoryStockPurchaseResource;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\StockPurchaseRepositoryInterface;
use App\Services\StockPurchaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryStockPurchasesController extends Controller
{
    public function __construct(
        private StockPurchaseRepositoryInterface $purchaseRepository,
        private ProductRepositoryInterface $productRepository,
        private StockPurchaseService $purchaseService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('inventory.view'), 403);

        $request->validate(['per_page' => ['nullable', 'integer', 'min:1', 'max:100']]);

        $purchases = $this->purchaseRepository->paginateRecent($request->integer('per_page', 20));

        return response()->json([
            'data' => InventoryStockPurchaseResource::collection($purchases->getCollection()),
            'meta' => [
                'current_page' => $purchases->currentPage(),
                'last_page' => $purchases->lastPage(),
                'total' => $purchases->total(),
            ],
        ]);
    }

    public function store(RecordPurchasesRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('inventory.create'), 403);

        $items = collect($request->validated('items'))
            ->map(function (array $item): array {
                $product = $this->productRepository->findById((int) $item['product_id']);

                abort_unless($product, 404);

                return [...$item, 'product' => $product];
            })
            ->all();

        $purchases = collect($this->purchaseService->recordPurchases($items, [
            'supplier_name' => $request->validated('supplier_name'),
            'invoice_no' => $request->validated('invoice_no'),
            'purchased_at' => $request->validated('purchased_at'),
        ], $request->user()->id))->each->load('product');

        return response()->json([
            'message' => 'Purchase recorded and stock updated.',
            'data' => InventoryStockPurchaseResource::collection($purchases),
        ], 201);
    }
}
