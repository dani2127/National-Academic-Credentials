<?php

namespace App\Console\Commands;

use App\Mail\SubscriptionExpiringSoon;
use App\Models\EmployerSubscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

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

        $this->info("Checking for subscriptions expiring on " . $targetDate->toDateString() . "...");

        // Only subscriptions expiring on that exact day, so a daily run sends each reminder once
        $expiringSubscriptions = EmployerSubscription::active()
            ->whereDate('expires_at', $targetDate->toDateString())
            ->with(['user', 'plan'])
            ->get();

        if ($expiringSubscriptions->isEmpty()) {
            $this->info('No subscriptions expiring soon.');
            return Command::SUCCESS;
        }

        $count = 0;
        foreach ($expiringSubscriptions as $subscription) {
            Mail::to($subscription->user->email)->queue(new SubscriptionExpiringSoon($subscription));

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
