<?php

namespace App\Services;

use App\Actions\NormalizePhone;
use App\Models\Client;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ClientDuplicateService
{
    /** @var array<int, string> */
    private const ReferencingTables = ['appointments', 'bills', 'bridal_engagements', 'walk_ins', 'client_memberships'];

    public function __construct(private NormalizePhone $normalizePhone) {}

    /**
     * Groups of clients sharing a normalized phone number within the current tenant.
     *
     * @return Collection<string, Collection<int, Client>>
     */
    public function duplicateGroups(): Collection
    {
        return Client::query()->orderBy('id')->get()
            ->filter(fn (Client $client): bool => $this->normalizePhone->handle($client->phone) !== '')
            ->groupBy(fn (Client $client): string => $this->normalizePhone->handle($client->phone))
            ->filter(fn (Collection $group): bool => $group->count() > 1);
    }

    /** @return Collection<int, Client> */
    public function clientsWithoutPhone(): Collection
    {
        return Client::query()->orderBy('id')->get()
            ->filter(fn (Client $client): bool => $this->normalizePhone->handle($client->phone) === ''
                && $client->name !== QuickBillService::WalkInClientName)
            ->values();
    }

    /** @return array{bills: int, appointments: int, last_visit: ?string} */
    public function usageOf(Client $client): array
    {
        $tenantId = $client->tenant_id;

        return [
            'bills' => DB::table('bills')->where('tenant_id', $tenantId)->where('client_id', $client->id)->count(),
            'appointments' => DB::table('appointments')->where('tenant_id', $tenantId)->where('client_id', $client->id)->count(),
            'last_visit' => DB::table('bills')->where('tenant_id', $tenantId)->where('client_id', $client->id)->max('created_at'),
        ];
    }

    /**
     * Groups whose members all share one normalized name, which are safe to merge automatically.
     *
     * @return Collection<string, Collection<int, Client>>
     */
    public function autoMergeableGroups(): Collection
    {
        return $this->duplicateGroups()
            ->map(fn (Collection $group): Collection => $group->groupBy(fn (Client $client): string => $this->normalizeName($client->name)))
            ->flatMap(fn (Collection $byName, string $phone): array => $byName
                ->filter(fn (Collection $sameName): bool => $sameName->count() > 1)
                ->mapWithKeys(fn (Collection $sameName, string $name): array => ["{$phone}|{$name}" => $sameName])
                ->all());
    }

    /**
     * Moves every reference to the oldest client and soft-deletes the rest.
     *
     * @param  Collection<int, Client>  $group
     */
    public function merge(Collection $group): Client
    {
        $group = $group->sortBy('id')->values();
        $keeper = $group->first();

        DB::transaction(function () use ($group, $keeper): void {
            foreach ($group->slice(1) as $duplicate) {
                foreach (self::ReferencingTables as $table) {
                    DB::table($table)
                        ->where('tenant_id', $keeper->tenant_id)
                        ->where('client_id', $duplicate->id)
                        ->update(['client_id' => $keeper->id]);
                }

                $duplicate->delete();

                Log::info('Merged duplicate client', [
                    'tenant_id' => $keeper->tenant_id,
                    'kept_client_id' => $keeper->id,
                    'merged_client_id' => $duplicate->id,
                    'phone' => $duplicate->phone,
                ]);
            }
        });

        return $keeper;
    }

    private function normalizeName(string $name): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/', ' ', $name)));
    }
}
