<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Reference data every installation needs
        $this->call([
            RolesAndPermissionsSeeder::class,
            ChatbotFaqSeeder::class,
            SubscriptionPlanSeeder::class,
        ]);

        // Demo accounts all share a publicly documented password, so they are only
        // created in demo mode (NACVS_DEMO_MODE; off by default in production).
        // A real installation creates its first admin with `php artisan nacvs:create-admin`.
        if (config('nacvs.demo_mode')) {
            $this->call([
                SuperAdminSeeder::class,
                DemoDataSeeder::class,
            ]);
        }
    }
}
