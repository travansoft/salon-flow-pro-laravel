<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\Tenant;
use App\Services\ClientDuplicateService;
use App\Services\TenantContext;
use Illuminate\Console\Command;

class FindDuplicateClientPhones extends Command
{
    /** @var string */
    protected $signature = 'clients:find-duplicate-phones';

    /** @var string */
    protected $description = 'Read-only report of clients sharing a phone number, and clients with no phone';

    public function handle(ClientDuplicateService $duplicates, TenantContext $tenantContext): int
    {
        $totalGroups = 0;
        $totalMissing = 0;

        foreach (Tenant::query()->orderBy('id')->get() as $tenant) {
            $tenantContext->set($tenant);

            $groups = $duplicates->duplicateGroups();
            $missing = $duplicates->clientsWithoutPhone();

            $this->info("Tenant {$tenant->id} ({$tenant->name}): {$groups->count()} duplicate phone group(s), {$missing->count()} client(s) without a phone.");

            foreach ($groups as $phone => $group) {
                $this->line("  Phone {$phone}");

                $this->table(
                    ['Client id', 'Name', 'Bills', 'Appointments', 'Last visit'],
                    $group->map(function (Client $client) use ($duplicates): array {
                        $usage = $duplicates->usageOf($client);

                        return [$client->id, $client->name, $usage['bills'], $usage['appointments'], $usage['last_visit'] ?? '-'];
                    })->all(),
                );
            }

            foreach ($missing as $client) {
                $this->line("  No phone: #{$client->id} {$client->name}");
            }

            $totalGroups += $groups->count();
            $totalMissing += $missing->count();
        }

        $this->comment("Total: {$totalGroups} duplicate phone group(s), {$totalMissing} client(s) without a phone.");

        return self::SUCCESS;
    }
}
