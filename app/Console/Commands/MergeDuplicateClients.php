<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\ClientDuplicateService;
use App\Services\TenantContext;
use Illuminate\Console\Command;

class MergeDuplicateClients extends Command
{
    /** @var string */
    protected $signature = 'clients:merge-duplicates {--dry-run : List what would be merged without changing anything}';

    /** @var string */
    protected $description = 'Merge clients sharing both the same name and phone into the oldest record';

    public function handle(ClientDuplicateService $duplicates, TenantContext $tenantContext): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $merged = 0;

        foreach (Tenant::query()->orderBy('id')->get() as $tenant) {
            $tenantContext->set($tenant);

            foreach ($duplicates->autoMergeableGroups() as $group) {
                $ids = $group->pluck('id')->implode(', ');
                $verb = $dryRun ? 'Would merge' : 'Merging';

                $this->info("{$verb} clients [{$ids}] ({$group->first()->name}, {$group->first()->phone}) in tenant {$tenant->id}...");

                if (! $dryRun) {
                    $duplicates->merge($group);
                }

                $merged += $group->count() - 1;
            }
        }

        $summary = $dryRun ? 'would be merged' : 'merged';

        $this->comment("{$merged} duplicate client record(s) {$summary}. Groups with the same phone but different names need manual review.");

        return self::SUCCESS;
    }
}
