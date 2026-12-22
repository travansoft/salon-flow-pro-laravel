<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Service;
use App\Models\StaffProfile;
use App\Repositories\Contracts\ClientRepositoryInterface;
use App\Repositories\Contracts\ServiceRepositoryInterface;
use App\Repositories\Contracts\StaffProfileRepositoryInterface;
use App\Services\MembershipService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BillingReferenceController extends Controller
{
    public function __construct(
        private ServiceRepositoryInterface $serviceRepository,
        private StaffProfileRepositoryInterface $staffProfileRepository,
        private ClientRepositoryInterface $clientRepository,
        private TenantContext $tenantContext,
        private MembershipService $membershipService,
    ) {}

    public function catalog(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('billing.create'), 403);

        $tenant = $this->tenantContext->get();

        $services = $this->serviceRepository->getActiveFiltered(null, null)
            ->loadMissing('comboItems.component')
            ->sortBy('name');

        $categories = $services
            ->groupBy(fn (Service $service): string => (string) ($service->category_id ?? 0))
            ->map(function ($group): array {
                $category = $group->first()->category;

                return [
                    'id' => $category?->id,
                    'name' => $category?->name ?? 'Other',
                    'type' => $category?->type?->value ?? 'service',
                    'items' => $group->map(fn (Service $service): array => $this->presentService($service))->values(),
                ];
            })
            ->sortBy('name')
            ->values();

        return response()->json([
            'data' => [
                'gst_inclusive' => (bool) $tenant->gst_inclusive,
                'default_gst_rate' => (float) $tenant->default_gst_rate,
                'categories' => $categories,
            ],
        ]);
    }

    public function staff(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('billing.create'), 403);

        $staff = $this->staffProfileRepository->getActive($request->user()->can('billing.assignOwner'))
            ->load(['services' => fn ($services) => $services->where('services.restrict_staff', true)->select('services.id')])
            ->sortBy(fn (StaffProfile $member): array => [(int) $member->is_owner, $member->name]);

        return response()->json([
            'data' => $staff->map(fn (StaffProfile $member): array => [
                'id' => $member->id,
                'name' => $member->name,
                'is_owner' => (bool) $member->is_owner,
                'service_ids' => $member->services->pluck('id')->values(),
            ])->values(),
        ]);
    }

    public function clients(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('billing.create'), 403);

        $term = trim((string) $request->query('q', ''));

        $clients = $term === ''
            ? collect()
            : $this->clientRepository->search($term)->take(20);

        $memberships = $this->membershipService->activeForMany($clients->pluck('id')->all());

        return response()->json([
            'data' => $clients->map(fn (Client $client): array => [
                'id' => $client->id,
                'name' => $client->name,
                'phone' => $client->phone,
                'gst_number' => $client->gst_number,
                'membership' => $this->membershipService->summaryFor($memberships->get($client->id)),
            ])->values(),
        ]);
    }

    /** @return array<string, mixed> */
    private function presentService(Service $service): array
    {
        $defaultRate = (float) $this->tenantContext->get()->default_gst_rate;

        return [
            'id' => $service->id,
            'code' => $service->code,
            'name' => $service->name,
            'type' => $service->type()->value,
            'price' => (float) $service->price,
            'tax_rate' => (float) $service->effectiveTaxRate($defaultRate),
            'duration_minutes' => (int) $service->duration_minutes,
            'requires_rate_confirmation' => (bool) $service->requires_rate_confirmation,
            'is_combo' => (bool) $service->is_combo,
            'restrict_staff' => (bool) $service->restrict_staff,
            'components' => $service->is_combo
                ? $service->comboItems->map(fn ($comboItem): array => [
                    'id' => $comboItem->component_service_id,
                    'name' => $comboItem->component->name,
                    'price' => (float) $comboItem->price,
                ])->values()
                : [],
        ];
    }
}
