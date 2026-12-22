<?php

namespace App\Repositories\Contracts;

use App\Models\ClientMembership;
use Illuminate\Database\Eloquent\Collection;

interface ClientMembershipRepositoryInterface
{
    public function findById(int $id): ?ClientMembership;

    /** @return Collection<int, ClientMembership> */
    public function getAll(): Collection;

    /** @return Collection<int, ClientMembership> */
    public function getForClient(int $clientId): Collection;

    public function findActiveForClient(int $clientId, string $date): ?ClientMembership;

    public function latestEndDateForClient(int $clientId): ?string;

    /**
     * @param  array<int, int>  $clientIds
     * @return Collection<int, ClientMembership>
     */
    public function getActiveForClients(array $clientIds, string $date): Collection;

    /** @return Collection<int, ClientMembership> */
    public function getExpiringBetween(string $from, string $to): Collection;

    /** @param array<string, mixed> $data */
    public function create(array $data): ClientMembership;
}
