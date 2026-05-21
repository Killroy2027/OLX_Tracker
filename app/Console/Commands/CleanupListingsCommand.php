<?php

namespace App\Console\Commands;

use App\Models\Listing;
use Illuminate\Console\Command;

class CleanupListingsCommand extends Command
{
    protected $signature = 'listings:cleanup';

    protected $description = 'Delete old deactivated listings with no subscriptions';

    public function handle(): int
    {
        $days = config('olx.cleanup_days');

        $count = Listing::where('is_active', false)
            ->where('updated_at', '<', now()->subDays($days))
            ->doesntHave('subscriptions')
            ->delete();

        $this->info("Deleted {$count} inactive listings.");

        return Command::SUCCESS;
    }
}
