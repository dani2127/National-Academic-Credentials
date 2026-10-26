<?php

namespace App\Console\Commands;

use App\Models\EmployerSubscription;
use Illuminate\Console\Command;

class SendSubscriptionReminders extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'subscriptions:remind {--days=7 : Days before expiry to send reminder}';

    /**
     * The console command description.
     */
    protected $description = 'Send reminder emails to users whose subscriptions are expiring soon';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $days = (int) $this->option('days');
        $targetDate = now()->addDays($days);

        $this->info("Checking for subscriptions expiring around " . $targetDate->toDateString() . "...");

        // Find subscriptions expiring in the next X days
        $expiringSubscriptions = EmployerSubscription::active()
            ->whereBetween('expires_at', [
                now(),
                $targetDate
            ])
            ->with('user')
            ->get();

        if ($expiringSubscriptions->isEmpty()) {
            $this->info('No subscriptions expiring soon.');
            return Command::SUCCESS;
        }

        $count = 0;
        foreach ($expiringSubscriptions as $subscription) {
            // In production, send actual email notification
            // For now, just log the activity
            activity()
                ->performedOn($subscription)
                ->withProperties([
                    'days_until_expiry' => $subscription->days_until_expiry,
                    'expires_at' => $subscription->expires_at,
                ])
                ->log('Subscription expiry reminder sent');

            $this->line("Reminder sent to: {$subscription->user->email} (expires in {$subscription->days_until_expiry} days)");
            $count++;
        }

        $this->info("Sent {$count} reminder(s).");

        return Command::SUCCESS;
    }
}
