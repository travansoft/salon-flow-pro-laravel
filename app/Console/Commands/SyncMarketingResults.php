<?php

namespace App\Console\Commands;

use App\Services\Marketing\MarketingSyncService;
use Illuminate\Console\Command;

class SyncMarketingResults extends Command
{
    protected $signature = 'marketing:sync';

    protected $description = 'Write the daily marketing totals to the results sheet';

    public function handle(MarketingSyncService $sync): int
    {
        $result = $sync->run();

        $this->comment($result['message']);

        return $result['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
