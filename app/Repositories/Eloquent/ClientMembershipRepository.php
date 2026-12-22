<?php

namespace App\Repositories\Eloquent;

use App\Models\ClientMembership;
use App\Repositories\Contracts\ClientMembershipRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class ClientMembershipRepository implements ClientMembershipRepositoryInterface
{
    public function __construct(private ClientMembership $model) {}

    public function findById(int $id): ?ClientMembership
    {
        return $this->model->with(['client', 'plan'])->find($id);
    }

    /** @return Collection<int, ClientMembership> */
    public function getAll(): Collection
    {
        return $this->model->with(['client', 'plan'])->orderByDesc('ends_on')->orderByDesc('id')->get();
    }

    /** @return Collection<int, ClientMembership> */
    public function getForClient(int $clientId): Collection
    {
        return $this->model->with('plan')->where('client_id', $clientId)->orderByDesc('ends_on')->get();
    }

    public function findActiveForClient(int $clientId, string $date): ?ClientMembership
    {
        return $this->model->with('plan')
            ->where('client_id', $clientId)
            ->activeOn($date)
            ->orderByDesc('ends_on')
            ->first();
    }

    public function latestEndDateForClient(int $clientId): ?string
    {
        $latest = $this->model->where('client_id', $clientId)->max('ends_on');

        return $latest === null ? null : substr((string) $latest, 0, 10);
    }

    /**
     * @param  array<int, int>  $clientIds
     * @return Collection<int, ClientMembership>
     */
    public function getActiveForClients(array $clientIds, string $date): Collection
    {
        return $this->model->with('plan')
            ->whereIn('client_id', $clientIds)
            ->activeOn($date)
            ->orderByDesc('ends_on')
            ->get();
    }

    /** @return Collection<int, ClientMembership> */
    public function getExpiringBetween(string $from, string $to): Collection
    {
        return $this->model->with(['client', 'plan'])
            ->whereDate('ends_on', '>=', $from)
            ->whereDate('ends_on', '<=', $to)
            ->orderBy('ends_on')
            ->get();
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): ClientMembership
    {
        return $this->model->create($data);
    }
}
