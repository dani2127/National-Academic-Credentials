<?php

namespace App\Console\Commands;

use App\Services\SubscriptionService;
use Illuminate\Console\Command;

class ExpireSubscriptions extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'subscriptions:expire';

    /**
     * The console command description.
     */
    protected $description = 'Expire overdue subscriptions that have passed their expiry date';

    /**
     * Execute the console command.
     */
    public function handle(SubscriptionService $subscriptionService): int
    {
        $this->info('Checking for overdue subscriptions...');

        $expiredCount = $subscriptionService->expireOverdueSubscriptions();

        if ($expiredCount > 0) {
            $this->info("Expired {$expiredCount} subscription(s).");
        } else {
            $this->info('No overdue subscriptions found.');
        }

        return Command::SUCCESS;
    }
}
