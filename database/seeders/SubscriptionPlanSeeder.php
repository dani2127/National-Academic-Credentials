<?php

namespace Database\Seeders;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class SubscriptionPlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Basic',
                'slug' => 'basic',
                'description' => 'Perfect for small businesses with occasional verification needs. Includes basic verification features.',
                'monthly_price' => 500.00,
                'annual_price' => 5000.00, // ~17% discount
                'monthly_quota' => 50,
                'bulk_verification' => false,
                'api_access' => false,
                'priority_support' => false,
                'detailed_reports' => false,
                'fraud_alerts' => false,
                'talent_search' => false,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Premium',
                'slug' => 'premium',
                'description' => 'Ideal for growing companies. Includes bulk verification, detailed reports, and priority support.',
                'monthly_price' => 1500.00,
                'annual_price' => 15000.00, // ~17% discount
                'monthly_quota' => 200,
                'bulk_verification' => true,
                'api_access' => false,
                'priority_support' => true,
                'detailed_reports' => true,
                'fraud_alerts' => true,
                'talent_search' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Enterprise',
                'slug' => 'enterprise',
                'description' => 'For large organizations with high-volume verification needs. Includes API access and all premium features.',
                'monthly_price' => 5000.00,
                'annual_price' => 50000.00, // ~17% discount
                'monthly_quota' => 1000,
                'bulk_verification' => true,
                'api_access' => true,
                'priority_support' => true,
                'detailed_reports' => true,
                'fraud_alerts' => true,
                'talent_search' => true,
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::updateOrCreate(
                ['slug' => $plan['slug']],
                $plan
            );
        }

        $this->command->info('Subscription plans seeded successfully.');
    }
}
