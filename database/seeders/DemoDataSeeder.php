<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\HigherEducationInstitution;
use App\Models\User;
use App\Models\Graduate;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // ============ SAMPLE INSTITUTIONS ============
        $aau = HigherEducationInstitution::firstOrCreate(
            ['short_name' => 'AAU'],
            [
                'name'   => 'Addis Ababa University',
                'institution_type' => 'University',
                'region' => 'Addis Ababa',
                'city'   => 'Addis Ababa',
                'address' => 'King George VI St, Addis Ababa',
                'phone'  => '+251111239800',
                'email'  => 'info@aau.edu.et',
                'website' => 'https://www.aau.edu.et',
                'moe_registration_number' => 'MOE-HEI-001',
                'is_active' => true,
            ]
        );

        $ju = HigherEducationInstitution::firstOrCreate(
            ['short_name' => 'JU'],
            [
                'name'   => 'Jimma University',
                'institution_type' => 'University',
                'region' => 'Oromia',
                'city'   => 'Jimma',
                'address' => 'Jimma, Oromia Region',
                'phone'  => '+251471111394',
                'email'  => 'info@ju.edu.et',
                'website' => 'https://www.ju.edu.et',
                'moe_registration_number' => 'MOE-HEI-002',
                'is_active' => true,
            ]
        );

        $bdu = HigherEducationInstitution::firstOrCreate(
            ['short_name' => 'BDU'],
            [
                'name'   => 'Bahir Dar University',
                'institution_type' => 'University',
                'region' => 'Amhara',
                'city'   => 'Bahir Dar',
                'address' => 'Bahir Dar, Amhara Region',
                'phone'  => '+251582205932',
                'email'  => 'info@bdu.edu.et',
                'website' => 'https://www.bdu.edu.et',
                'moe_registration_number' => 'MOE-HEI-003',
                'is_active' => true,
            ]
        );

        // ============ SAMPLE HEI STAFF ============

        // AAU Dean
        $aauDean = User::firstOrCreate(
            ['email' => 'dean@aau.edu.et'],
            [
                'name'     => 'AAU Dean',
                'password' => Hash::make('admin123456'),
                'phone'    => '+251911100001',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $aauDean->assignRole('hei-dean');
        $aauDean->institutions()->syncWithoutDetaching([$aau->id => ['role_in_hei' => 'Dean of Students']]);

        // AAU Vice President
        $aauVP = User::firstOrCreate(
            ['email' => 'vp@aau.edu.et'],
            [
                'name'     => 'AAU Vice President',
                'password' => Hash::make('admin123456'),
                'phone'    => '+251911100002',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $aauVP->assignRole('hei-vp');
        $aauVP->institutions()->syncWithoutDetaching([$aau->id => ['role_in_hei' => 'Academic Vice President']]);

        // AAU Registrar
        $aauReg = User::firstOrCreate(
            ['email' => 'registrar@aau.edu.et'],
            [
                'name'     => 'AAU Registrar',
                'password' => Hash::make('admin123456'),
                'phone'    => '+251911100003',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $aauReg->assignRole('hei-registrar');
        $aauReg->institutions()->syncWithoutDetaching([$aau->id => ['role_in_hei' => 'Head Registrar']]);

        // JU Dean
        $juDean = User::firstOrCreate(
            ['email' => 'dean@ju.edu.et'],
            [
                'name'     => 'JU Dean',
                'password' => Hash::make('admin123456'),
                'phone'    => '+251911200001',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $juDean->assignRole('hei-dean');
        $juDean->institutions()->syncWithoutDetaching([$ju->id => ['role_in_hei' => 'Dean']]);

        // JU Vice President
        $juVP = User::firstOrCreate(
            ['email' => 'vp@ju.edu.et'],
            [
                'name'     => 'JU Vice President',
                'password' => Hash::make('admin123456'),
                'phone'    => '+251911200002',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $juVP->assignRole('hei-vp');
        $juVP->institutions()->syncWithoutDetaching([$ju->id => ['role_in_hei' => 'Vice President']]);

        // Legacy HEI Admin (for backward compatibility)
        $aauAdmin = User::firstOrCreate(
            ['email' => 'admin@aau.edu.et'],
            [
                'name'     => 'AAU Admin (Legacy)',
                'password' => Hash::make('admin123456'),
                'phone'    => '+251911100099',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $aauAdmin->assignRole('hei-admin');
        $aauAdmin->institutions()->syncWithoutDetaching([$aau->id => ['role_in_hei' => 'Admin']]);

        // ============ SAMPLE GRADUATES ============

        $sampleGraduates = [
            [
                'institution_id'    => $aau->id,
                'first_name'        => 'Abebe',
                'last_name'         => 'Bikila',
                'grandfather_name'  => 'Demissie',
                'date_of_birth'     => '1998-03-15',
                'gender'            => 'Male',
                'fayda_national_id' => 'FID-100001',
                'student_id_number' => 'AAU/2020/0001',
                'email'             => 'abebe.bikila@email.com',
                'program_name'      => 'Computer Science',
                'field_of_study'    => 'Software Engineering',
                'degree_type'       => 'BSc',
                'graduation_year'   => 2024,
                'graduation_date'   => '2024-07-15',
                'cgpa'              => 3.75,
                'status'            => 'moe_approved',
                'certificate_number' => 'ETH-2024-AAU-000001',
                'submitted_by'      => $aauReg->id,
                'dean_approved_by'  => $aauDean->id,
                'dean_approved_at'  => '2024-07-25',
                'vp_approved_by'    => $aauVP->id,
                'vp_approved_at'    => '2024-08-01',
                'moe_approved_at'   => '2024-08-15',
            ],
            [
                'institution_id'    => $aau->id,
                'first_name'        => 'Tigist',
                'last_name'         => 'Haile',
                'grandfather_name'  => 'Gebreselassie',
                'date_of_birth'     => '1999-07-22',
                'gender'            => 'Female',
                'fayda_national_id' => 'FID-100002',
                'student_id_number' => 'AAU/2020/0042',
                'email'             => 'tigist.haile@email.com',
                'program_name'      => 'Electrical Engineering',
                'field_of_study'    => 'Power Systems',
                'degree_type'       => 'BSc',
                'graduation_year'   => 2024,
                'graduation_date'   => '2024-07-15',
                'cgpa'              => 3.50,
                'status'            => 'vp_approved',
                'submitted_by'      => $aauReg->id,
                'dean_approved_by'  => $aauDean->id,
                'dean_approved_at'  => '2024-07-20',
                'vp_approved_by'    => $aauVP->id,
                'vp_approved_at'    => '2024-08-01',
            ],
            [
                'institution_id'    => $ju->id,
                'first_name'        => 'Dawit',
                'last_name'         => 'Kebede',
                'grandfather_name'  => 'Tadesse',
                'date_of_birth'     => '1997-11-05',
                'gender'            => 'Male',
                'fayda_national_id' => 'FID-200001',
                'student_id_number' => 'JU/2019/0100',
                'email'             => 'dawit.kebede@email.com',
                'program_name'      => 'Medicine',
                'field_of_study'    => 'General Medicine',
                'degree_type'       => 'MSc',
                'graduation_year'   => 2024,
                'graduation_date'   => '2024-06-20',
                'cgpa'              => 3.85,
                'status'            => 'pending',
                'submitted_by'      => $juDean->id,
            ],
        ];

        foreach ($sampleGraduates as $data) {
            Graduate::firstOrCreate(
                ['student_id_number' => $data['student_id_number']],
                $data
            );
        }

        // ============ GRADUATE SELF-SERVICE USER ============
        // Link Abebe Bikila's record to a login account
        $graduateUser = User::firstOrCreate(
            ['email' => 'graduate@nacvs.et'],
            [
                'name'              => 'Abebe Bikila Demissie',
                'password'          => Hash::make('admin123456'),
                'phone'             => '+251911100010',
                'is_active'         => true,
                'email_verified_at' => now(),
            ]
        );
        $graduateUser->assignRole('graduate');

        // Link the graduate record to this user account
        Graduate::where('student_id_number', 'AAU/2020/0001')
            ->whereNull('user_id')
            ->update(['user_id' => $graduateUser->id]);

        // ============ EMPLOYER USER ============
        $employerUser = User::firstOrCreate(
            ['email' => 'employer@nacvs.et'],
            [
                'name'              => 'Ethiopian Airlines HR',
                'password'          => Hash::make('admin123456'),
                'phone'             => '+251911100020',
                'is_active'         => true,
                'email_verified_at' => now(),
            ]
        );
        $employerUser->assignRole('employer');

        // The demo organisation is already approved by the Ministry (EnsureEmployerApproved)
        $employerUser->employerProfile()->firstOrCreate([], [
            'organization_name' => 'Ethiopian Airlines Group',
            'organization_type' => 'company',
            'tin'               => '0000000001',
            'contact_title'     => 'HR Manager',
            'contact_phone'     => '+251911100020',
            'license_name'      => 'demo-license.txt',
            'license_mime'      => 'text/plain',
            'license_data'      => base64_encode('Demo organisation: no real license.'),
            'status'            => \App\Models\EmployerProfile::STATUS_APPROVED,
            'reviewed_at'       => now(),
        ]);

        // ============ SYSTEM SETTINGS ============
        $settings = [
            ['key' => 'system_name',          'value' => 'National Academic Credentials Verification System', 'group' => 'general'],
            ['key' => 'system_acronym',       'value' => 'NACVS', 'group' => 'general'],
            ['key' => 'support_email',        'value' => 'support@nacvs.gov.et', 'group' => 'contact'],
            ['key' => 'support_phone',        'value' => '+251111234567', 'group' => 'contact'],
            ['key' => 'cert_number_prefix',   'value' => 'ETH', 'group' => 'credentials'],
            ['key' => 'fraud_lookup_threshold', 'value' => '5', 'group' => 'security', 'description' => 'Max lookups per cert per hour before fraud flag'],
            ['key' => 'max_bulk_records',     'value' => '500', 'group' => 'verification', 'description' => 'Max records per bulk Excel upload'],
            ['key' => 'default_language',     'value' => 'en', 'group' => 'localization'],
        ];

        foreach ($settings as $s) {
            SystemSetting::firstOrCreate(['key' => $s['key']], $s);
        }

        $this->command->info('✅ 3 Institutions, 7 HEI staff (Dean + VP + Registrar for AAU/JU + legacy admin), 3 sample graduates, and system settings created.');
    }
}
