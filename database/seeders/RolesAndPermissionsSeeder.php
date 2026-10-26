<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // ============ CREATE ALL PERMISSIONS ============

        $permissions = [
            // Credential Management
            'credential.create',
            'credential.view-own',
            'credential.view-all',
            'credential.view-institution',
            'credential.edit',
            'credential.delete',
            'credential.hei-approve',
            'credential.hei-reject',
            'credential.moe-approve',
            'credential.moe-reject',
            'credential.revoke',
            'credential.download-pdf',
            'credential.view-qr',

            // Institution Management
            'institution.create',
            'institution.edit',
            'institution.delete',
            'institution.view-all',
            'institution.view-own',

            // User Management
            'user.create',
            'user.edit',
            'user.delete',
            'user.view-all',
            'user.assign-role',
            'user.activate',

            // Verification
            'verification.public',
            'verification.bulk-upload',
            'verification.view-logs',

            // Fraud Management
            'fraud.flag',
            'fraud.investigate',
            'fraud.clear',
            'fraud.view-all',

            // Error Reports
            'error-report.create',
            'error-report.view-own',
            'error-report.view-institution',
            'error-report.view-all',
            'error-report.resolve',

            // Audit
            'audit.view-all',
            'audit.export',

            // Analytics & Reports
            'analytics.view',
            'analytics.export',

            // System Settings
            'settings.view',
            'settings.edit',

            // Chatbot Management
            'chatbot.manage-faqs',
            'chatbot.view-conversations',
            'chatbot.manage-escalations',
            'chatbot.view-analytics',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // ============ CREATE ALL ROLES ============

        // 1. Super Admin — full system control
        $superAdmin = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $superAdmin->givePermissionTo(Permission::all());

        // 2. Ministry Admin — national approval + analytics
        $ministryAdmin = Role::firstOrCreate(['name' => 'ministry-admin', 'guard_name' => 'web']);
        $ministryAdmin->givePermissionTo([
            'credential.view-all', 'credential.moe-approve', 'credential.moe-reject', 'credential.revoke',
            'credential.download-pdf', 'credential.view-qr',
            'institution.view-all',
            'user.view-all',
            'verification.view-logs',
            'fraud.flag', 'fraud.investigate', 'fraud.clear', 'fraud.view-all',
            'error-report.view-all',
            'audit.view-all', 'audit.export',
            'analytics.view', 'analytics.export',
        ]);

        // 3. HEI Dean — first-level HEI approval
        $heiDean = Role::firstOrCreate(['name' => 'hei-dean', 'guard_name' => 'web']);
        $heiDean->givePermissionTo([
            'credential.view-institution', 'credential.edit',
            'credential.hei-approve', 'credential.hei-reject',
            'credential.download-pdf', 'credential.view-qr',
            'institution.view-own',
            'error-report.view-institution', 'error-report.resolve',
            'fraud.flag',
        ]);

        // 4. HEI Vice President — final HEI approval
        $heiVP = Role::firstOrCreate(['name' => 'hei-vp', 'guard_name' => 'web']);
        $heiVP->givePermissionTo([
            'credential.view-institution', 'credential.edit',
            'credential.hei-approve', 'credential.hei-reject',
            'credential.download-pdf', 'credential.view-qr',
            'institution.view-own',
            'error-report.view-institution', 'error-report.resolve',
            'fraud.flag',
        ]);

        // 5. HEI Admin — institution-level admin (routes and DemoDataSeeder still rely on this role)
        $heiAdmin = Role::firstOrCreate(['name' => 'hei-admin', 'guard_name' => 'web']);
        $heiAdmin->givePermissionTo([
            'credential.create', 'credential.view-institution', 'credential.edit',
            'credential.hei-approve', 'credential.hei-reject',
            'credential.download-pdf', 'credential.view-qr',
            'institution.view-own',
            'error-report.view-institution', 'error-report.resolve',
            'fraud.flag',
        ]);

        // 6. HEI Registrar — data entry
        $heiRegistrar = Role::firstOrCreate(['name' => 'hei-registrar', 'guard_name' => 'web']);
        $heiRegistrar->givePermissionTo([
            'credential.create', 'credential.view-institution', 'credential.edit',
            'credential.download-pdf', 'credential.view-qr',
            'institution.view-own',
            'error-report.view-institution',
        ]);

        // 7. Graduate — self-service
        $graduate = Role::firstOrCreate(['name' => 'graduate', 'guard_name' => 'web']);
        $graduate->givePermissionTo([
            'credential.view-own',
            'credential.download-pdf',
            'credential.view-qr',
            'error-report.create', 'error-report.view-own',
            'verification.public',
        ]);

        // 8. Employer — verification
        $employer = Role::firstOrCreate(['name' => 'employer', 'guard_name' => 'web']);
        $employer->givePermissionTo([
            'verification.public',
            'verification.bulk-upload',
        ]);

        // 9. Auditor — read-only audit access
        $auditor = Role::firstOrCreate(['name' => 'auditor', 'guard_name' => 'web']);
        $auditor->givePermissionTo([
            'credential.view-all',
            'institution.view-all',
            'user.view-all',
            'verification.view-logs',
            'fraud.view-all',
            'error-report.view-all',
            'audit.view-all', 'audit.export',
            'analytics.view',
        ]);

        // 10. Chatbot Admin — AI chatbot management
        $chatbotAdmin = Role::firstOrCreate(['name' => 'chatbot-admin', 'guard_name' => 'web']);
        $chatbotAdmin->givePermissionTo([
            'chatbot.manage-faqs',
            'chatbot.view-conversations',
            'chatbot.manage-escalations',
            'chatbot.view-analytics',
        ]);

        $this->command->info('✅ 10 Roles and ' . count($permissions) . ' Permissions created.');
    }
}
