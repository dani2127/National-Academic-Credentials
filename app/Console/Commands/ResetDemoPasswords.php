<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * Resets the seeded demo accounts to the shared demo password so a demo
 * deployment always has working logins. Does nothing unless demo mode is on
 * (NACVS_DEMO_MODE=true; off by default in production), because these are real
 * admin accounts with a publicly documented password.
 */
class ResetDemoPasswords extends Command
{
    protected $signature = 'nacvs:reset-demo-passwords';

    protected $description = 'Reset seeded demo accounts to the demo password (only when NACVS_DEMO_MODE=true)';

    /** Accounts created by SuperAdminSeeder and DemoDataSeeder. */
    private const DEMO_ACCOUNTS = [
        'admin@nacvs.gov.et', 'ministry@nacvs.gov.et', 'auditor@nacvs.gov.et', 'chatbot@nacvs.gov.et',
        'admin@aau.edu.et', 'dean@aau.edu.et', 'vp@aau.edu.et', 'registrar@aau.edu.et',
        'dean@ju.edu.et', 'vp@ju.edu.et',
        'graduate@nacvs.et', 'employer@nacvs.et',
    ];

    public function handle(): int
    {
        if (!config('nacvs.demo_mode')) {
            $this->info('Demo mode is off; demo passwords were not reset.');
            return Command::SUCCESS;
        }

        $count = User::whereIn('email', self::DEMO_ACCOUNTS)
            ->update(['password' => Hash::make(config('nacvs.demo_password'))]);

        $this->warn("Demo mode: reset {$count} demo account password(s).");

        return Command::SUCCESS;
    }
}
