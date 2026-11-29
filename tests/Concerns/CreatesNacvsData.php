<?php

namespace Tests\Concerns;

use App\Models\EmployerSubscription;
use App\Models\Graduate;
use App\Models\HigherEducationInstitution;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SubscriptionPlanSeeder;

trait CreatesNacvsData
{
    protected function seedRoles(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    protected function seedPlans(): void
    {
        $this->seed(SubscriptionPlanSeeder::class);
    }

    protected function makeInstitution(string $shortName = 'TU'): HigherEducationInstitution
    {
        return HigherEducationInstitution::create([
            'name' => "Test University {$shortName}",
            'short_name' => $shortName,
            'region' => 'Addis Ababa',
            'city' => 'Addis Ababa',
            'moe_registration_number' => "MOE-{$shortName}-001",
            // Official staff email domain (StaffController); tests of universities without one clear it
            'email_domain' => strtolower($shortName).'.edu.et',
            'is_active' => true,
        ]);
    }

    protected function makeUser(string $role, ?HigherEducationInstitution $institution = null): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);

        // Employers in tests belong to an organisation the Ministry has approved
        if ($role === 'employer') {
            $user->employerProfile()->create([
                'organization_name' => 'Test Employer PLC', 'organization_type' => 'company', 'tin' => '0000000002',
                'contact_title' => 'HR', 'contact_phone' => '+251900000000',
                'license_name' => 'license.pdf', 'license_mime' => 'application/pdf', 'license_data' => base64_encode('%PDF'),
                'status' => \App\Models\EmployerProfile::STATUS_APPROVED, 'reviewed_at' => now(),
            ]);
        }

        if ($institution) {
            $user->institutions()->attach($institution->id);
        }

        return $user;
    }

    protected function makeGraduate(HigherEducationInstitution $institution, array $overrides = []): Graduate
    {
        return Graduate::create(array_merge([
            'institution_id' => $institution->id,
            'first_name' => 'Abebe',
            'last_name' => 'Kebede',
            'email' => 'abebe@example.com',
            'program_name' => 'Computer Science',
            'field_of_study' => 'Computing',
            'degree_type' => 'BSc',
            'graduation_year' => 2025,
            'graduation_date' => '2025-07-01',
            'status' => Graduate::STATUS_PENDING,
        ], $overrides));
    }

    protected function makeSubscription(User $employer, array $overrides = []): EmployerSubscription
    {
        return EmployerSubscription::create(array_merge([
            'user_id' => $employer->id,
            'plan_type' => 'basic',
            'status' => EmployerSubscription::STATUS_ACTIVE,
            'starts_at' => now()->subDays(5),
            'expires_at' => now()->addDays(25),
            'monthly_quota' => 50,
            'quota_used' => 0,
            'price' => 500,
        ], $overrides));
    }
}
