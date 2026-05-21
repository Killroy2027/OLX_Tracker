<?php

namespace App\Console\Commands;

use App\Services\PriceCheckerService;
use Illuminate\Console\Command;

class CheckPricesCommand extends Command
{
    protected $signature = 'prices:check';

    protected $description = 'Check OLX listings for price changes and notify subscribers';

    public function handle(PriceCheckerService $service): int
    {
        $this->info('Checking prices...');

        $count = $service->checkBatch();

        $this->info("Done. Checked {$count} listings.");

        return Command::SUCCESS;
    }
}
