<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreServiceProductRequest;
use App\Http\Requests\Inventory\UpdateServiceProductRequest;
use App\Http\Resources\Api\V1\ServiceProductUsageResource;
use App\Models\Service;
use App\Models\ServiceProductUsage;
use App\Services\ServiceProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceProductsController extends Controller
{
    public function __construct(private ServiceProductService $serviceProductService) {}

    public function store(StoreServiceProductRequest $request, string $subdomain, Service $service): JsonResponse
    {
        abort_unless($request->user()->can('services.edit'), 403);

        $usage = $this->serviceProductService->addProduct(
            $service,
            (int) $request->validated('product_id'),
            (float) $request->validated('quantity_used'),
        );

        return (new ServiceProductUsageResource($usage->load('product')))->response()->setStatusCode(201);
    }

    public function update(UpdateServiceProductRequest $request, string $subdomain, Service $service, ServiceProductUsage $usage): ServiceProductUsageResource
    {
        abort_unless($request->user()->can('services.edit'), 403);
        abort_unless($usage->service_id === $service->id, 404);

        $usage = $this->serviceProductService->updateQuantity($usage, (float) $request->validated('quantity_used'));

        return new ServiceProductUsageResource($usage->load('product'));
    }

    public function destroy(Request $request, string $subdomain, Service $service, ServiceProductUsage $usage): JsonResponse
    {
        abort_unless($request->user()->can('services.edit'), 403);
        abort_unless($usage->service_id === $service->id, 404);

        $this->serviceProductService->removeProduct($usage);

        return response()->json(['message' => 'Product removed from service.']);
    }
}
