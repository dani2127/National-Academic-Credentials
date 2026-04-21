<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        // Create Super Admin user
        $admin = User::firstOrCreate(
            ['email' => 'admin@nacvs.gov.et'],
            [
                'name'               => 'System Administrator',
                'password'           => Hash::make('admin123456'),
                'fayda_national_id'  => 'ADMIN-000001',
                'phone'              => '+251911000001',
                'preferred_language' => 'en',
                'is_active'          => true,
                'email_verified_at'  => now(),
            ]
        );
        $admin->assignRole('super-admin');

        // Create a demo Ministry Admin
        $ministry = User::firstOrCreate(
            ['email' => 'ministry@nacvs.gov.et'],
            [
                'name'               => 'Ministry Admin (Demo)',
                'password'           => Hash::make('admin123456'),
                'fayda_national_id'  => 'MOE-000001',
                'phone'              => '+251911000002',
                'preferred_language' => 'en',
                'is_active'          => true,
                'email_verified_at'  => now(),
            ]
        );
        $ministry->assignRole('ministry-admin');

        // Create a demo Auditor
        $auditor = User::firstOrCreate(
            ['email' => 'auditor@nacvs.gov.et'],
            [
                'name'               => 'National Auditor (Demo)',
                'password'           => Hash::make('admin123456'),
                'fayda_national_id'  => 'AUD-000001',
                'phone'              => '+251911000003',
                'preferred_language' => 'en',
                'is_active'          => true,
                'email_verified_at'  => now(),
            ]
        );
        $auditor->assignRole('auditor');

        // Create a demo Chatbot Admin
        $chatbotAdmin = User::firstOrCreate(
            ['email' => 'chatbot@nacvs.gov.et'],
            [
                'name'               => 'Chatbot Administrator (Demo)',
                'password'           => Hash::make('admin123456'),
                'fayda_national_id'  => 'CBA-000001',
                'phone'              => '+251911000004',
                'preferred_language' => 'en',
                'is_active'          => true,
                'email_verified_at'  => now(),
            ]
        );
        $chatbotAdmin->assignRole('chatbot-admin');

        $this->command->info('✅ Super Admin, Ministry Admin, Auditor, and Chatbot Admin created.');
        $this->command->info('   Login: admin@nacvs.gov.et / admin123456');
    }
}
