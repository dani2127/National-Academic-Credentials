<?php

namespace App\Console\Commands;

use App\Services\SubscriptionService;
use Illuminate\Console\Command;

class ResetSubscriptionQuotas extends Command
{
    protected $signature = 'subscriptions:reset-quotas';

    protected $description = 'Reset the monthly verification quota of subscriptions whose month has rolled over';

    public function handle(SubscriptionService $subscriptionService): int
    {
        $count = $subscriptionService->resetDueQuotas();

        $this->info($count > 0 ? "Reset quota for {$count} subscription(s)." : 'No quotas due for reset.');

        return Command::SUCCESS;
    }
}
