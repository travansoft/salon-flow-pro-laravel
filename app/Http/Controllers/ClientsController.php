<?php

namespace App\Http\Controllers;

use App\Http\Requests\Clients\StoreClientRequest;
use App\Http\Requests\Clients\UpdateClientRequest;
use App\Models\Client;
use App\Repositories\Contracts\ClientRepositoryInterface;
use App\Services\ClientHistoryService;
use App\Services\MembershipService;
use App\Services\TenantContext;
use App\Services\TenantUrl;
use App\Services\XlsxWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ClientsController extends Controller
{
    public function __construct(
        private ClientRepositoryInterface $clientRepository,
        private TenantContext $tenantContext,
        private TenantUrl $tenantUrl,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('clients.view'), 403);

        $search = $request->query('search');
        $clients = $search ? $this->clientRepository->search($search) : $this->clientRepository->getAll();

        return view('admin.clients.index', ['clients' => $clients, 'search' => $search]);
    }

    public function export(Request $request, XlsxWriter $xlsxWriter): BinaryFileResponse
    {
        abort_unless($request->user()->can('clients.view'), 403);

        $search = $request->query('search');
        $clients = $search ? $this->clientRepository->search($search) : $this->clientRepository->getAll();

        $rows = $clients->map(fn (Client $client): array => [
            $client->name,
            $client->phone,
            $client->email,
            $client->gst_number,
            $client->notes,
            $client->created_at?->format('d M Y'),
        ])->all();

        $path = $xlsxWriter->build(
            'Clients',
            ['Name', 'Mobile', 'Email', 'GST Number', 'Notes', 'Added On'],
            $rows,
        );

        return response()
            ->download($path, 'clients-'.now()->format('Y-m-d').'.xlsx')
            ->deleteFileAfterSend();
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->can('clients.create'), 403);

        return view('admin.clients.create');
    }

    public function store(StoreClientRequest $request): RedirectResponse
    {
        abort_unless($request->user()->can('clients.create'), 403);

        $client = $this->clientRepository->create([
            ...$request->validated(),
            'tenant_id' => $this->tenantContext->get()->id,
        ]);

        return redirect($this->tenantUrl->route('clients.show', ['client' => $client]))->with('status', 'Client created.');
    }

    public function search(Request $request, MembershipService $membershipService): JsonResponse
    {
        abort_unless($request->user()->can('billing.create'), 403);

        $term = (string) $request->query('q', '');

        if ($term === '') {
            return response()->json(['clients' => []]);
        }

        $clients = $this->clientRepository->search($term)->take(10);
        $memberships = $membershipService->activeForMany($clients->pluck('id')->all());

        return response()->json([
            'clients' => $clients->map(fn (Client $client) => [
                'id' => $client->id,
                'name' => $client->name,
                'phone' => $client->phone,
                'gst_number' => $client->gst_number,
                'membership' => $membershipService->summaryFor($memberships->get($client->id)),
            ])->values(),
        ]);
    }

    public function show(Request $request, string $subdomain, Client $client, ClientHistoryService $historyService, MembershipService $membershipService): View
    {
        abort_unless($request->user()->can('clients.view'), 403);

        $client->load(['appointments' => fn ($query) => $query->latest('start_at')->with('services')]);

        $history = $historyService->historyFor($client, $request->user());

        return view('admin.clients.show', [
            'client' => $client,
            'history' => $history,
            'favourites' => $historyService->favouritesFrom($history),
            'memberships' => $request->user()->can('memberships.view') ? $membershipService->membershipsFor($client) : collect(),
            'activeMembership' => $membershipService->activeFor($client->id),
        ]);
    }

    public function edit(Request $request, string $subdomain, Client $client): View
    {
        abort_unless($request->user()->can('clients.edit'), 403);

        return view('admin.clients.edit', ['client' => $client]);
    }

    public function update(UpdateClientRequest $request, string $subdomain, Client $client): RedirectResponse
    {
        abort_unless($request->user()->can('clients.edit'), 403);

        $this->clientRepository->update($client, $request->validated());

        return redirect($this->tenantUrl->route('clients.show', ['client' => $client]))->with('status', 'Client updated.');
    }
}
