<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CatalogItemType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Services\StoreServiceRequest;
use App\Http\Requests\Services\UpdateServiceRequest;
use App\Http\Resources\Api\V1\ServiceCategoryResource;
use App\Http\Resources\Api\V1\ServiceProductUsageResource;
use App\Http\Resources\Api\V1\ServiceResource;
use App\Models\Service;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\ServiceCategoryRepositoryInterface;
use App\Repositories\Contracts\ServiceRepositoryInterface;
use App\Repositories\Contracts\StaffProfileRepositoryInterface;
use App\Services\ServiceCatalogService;
use App\Services\ServiceProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ServicesController extends Controller
{
    public function __construct(
        private ServiceRepositoryInterface $serviceRepository,
        private ServiceCategoryRepositoryInterface $categoryRepository,
        private StaffProfileRepositoryInterface $staffProfileRepository,
        private ServiceCatalogService $serviceCatalogService,
        private ServiceProductService $serviceProductService,
        private ProductRepositoryInterface $productRepository,
    ) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('services.view'), 403);

        $term = trim((string) $request->query('search'));
        $categoryId = $request->integer('category_id') ?: null;
        $type = CatalogItemType::tryFrom((string) $request->query('type'));

        $services = $this->serviceRepository->getActiveFiltered($term !== '' ? $term : null, $categoryId, $type)
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return response()->json([
            'data' => ServiceResource::collection($services)->resolve($request),
            'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => $services->count()],
        ]);
    }

    public function options(Request $request): JsonResponse
    {
        abort_unless($request->user()->canAny(['services.create', 'services.edit']), 403);

        return response()->json([
            'categories' => ServiceCategoryResource::collection($this->categoryRepository->getActive())->resolve($request),
            'component_services' => $this->serviceRepository->getActiveNonCombo()->map(fn (Service $service): array => [
                'id' => $service->id,
                'name' => $service->name,
                'price' => (float) $service->price,
            ])->values(),
            'staff' => $this->staffProfileRepository->getActive()->map(fn ($staff): array => [
                'id' => $staff->id,
                'name' => $staff->name,
            ])->values(),
        ]);
    }

    public function show(Request $request, string $subdomain, Service $service): JsonResponse
    {
        abort_unless($request->user()->can('services.view'), 403);

        $usages = $this->serviceProductService->getForService($service)->load('product');

        return response()->json([
            'data' => (new ServiceResource($service->load(['category', 'comboItems.component', 'staff'])))->resolve($request),
            'products' => ServiceProductUsageResource::collection($usages)->resolve($request),
            'available_products' => $this->productRepository->getActive()
                ->whereNotIn('id', $usages->pluck('product_id'))
                ->map(fn ($product): array => ['id' => $product->id, 'name' => $product->name])
                ->values(),
        ]);
    }

    public function store(StoreServiceRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('services.create'), 403);

        $service = $this->guardCombo(fn (): Service => $this->serviceCatalogService->create($request->validated(), $request->user()->id));

        return (new ServiceResource($service->load(['category', 'comboItems.component', 'staff'])))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateServiceRequest $request, string $subdomain, Service $service): ServiceResource
    {
        abort_unless($request->user()->can('services.edit'), 403);

        $service = $this->guardCombo(fn (): Service => $this->serviceCatalogService->update($service, $request->validated(), $request->user()->id));

        return new ServiceResource($service->load(['category', 'comboItems.component', 'staff']));
    }

    public function destroy(Request $request, string $subdomain, Service $service): JsonResponse
    {
        abort_unless($request->user()->can('services.delete'), 403);

        $this->serviceCatalogService->deactivate($service);

        return response()->json(['message' => 'Service disabled.']);
    }

    private function guardCombo(callable $callback): Service
    {
        try {
            return $callback();
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['combo_items' => $exception->getMessage()]);
        }
    }
}
