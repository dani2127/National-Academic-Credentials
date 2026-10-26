<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Employer subscriptions: turn off expired ones, and remind 7 days and 1 day before expiry.
// Runs while `php artisan schedule:work` (or a cron calling schedule:run) is active.
Schedule::command('subscriptions:expire')->hourly()->withoutOverlapping();
Schedule::command('subscriptions:reset-quotas')->dailyAt('00:05');
Schedule::command('subscriptions:remind --days=7')->dailyAt('08:00');
Schedule::command('subscriptions:remind --days=1')->dailyAt('08:00');
