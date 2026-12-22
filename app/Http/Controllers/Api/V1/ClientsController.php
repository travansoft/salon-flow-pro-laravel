<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Clients\StoreClientRequest;
use App\Http\Requests\Clients\UpdateClientRequest;
use App\Http\Resources\Api\V1\ClientResource;
use App\Models\Client;
use App\Repositories\Contracts\ClientRepositoryInterface;
use App\Services\ClientHistoryService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientsController extends Controller
{
    public function __construct(
        private ClientRepositoryInterface $clientRepository,
        private TenantContext $tenantContext,
    ) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('clients.view'), 403);

        return $this->paginatedClients($request);
    }

    public function searchForBooking(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('appointments.create'), 403);

        return $this->paginatedClients($request);
    }

    public function store(StoreClientRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('clients.create'), 403);

        return $this->createClient($request);
    }

    public function quickCreate(StoreClientRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('appointments.create'), 403);

        return $this->createClient($request);
    }

    public function show(Request $request, string $subdomain, Client $client, ClientHistoryService $historyService): ClientResource
    {
        abort_unless($request->user()->can('clients.view'), 403);

        $client->load(['appointments' => fn ($query) => $query->latest('start_at')->with('services')]);

        $history = $historyService->historyFor($client, $request->user());
        $client->setRelation('history', $history);
        $client->setRelation('favouriteServices', $historyService->favouritesFrom($history));

        return new ClientResource($client);
    }

    public function update(UpdateClientRequest $request, string $subdomain, Client $client): ClientResource
    {
        abort_unless($request->user()->can('clients.edit'), 403);

        $this->clientRepository->update($client, $request->validated());

        return new ClientResource($client->refresh());
    }

    private function createClient(StoreClientRequest $request): JsonResponse
    {
        $client = $this->clientRepository->create([
            ...$request->validated(),
            'tenant_id' => $this->tenantContext->get()->id,
        ]);

        return (new ClientResource($client))->response()->setStatusCode(201);
    }

    private function paginatedClients(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('search', $request->query('q', '')));
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);

        $clients = $this->clientRepository->paginate($term === '' ? null : $term, $perPage);

        return response()->json([
            'data' => ClientResource::collection(collect($clients->items()))->resolve(),
            'meta' => [
                'current_page' => $clients->currentPage(),
                'last_page' => $clients->lastPage(),
                'total' => $clients->total(),
            ],
        ]);
    }
}
