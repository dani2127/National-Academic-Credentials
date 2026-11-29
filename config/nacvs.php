<?php

return [
    /*
    |----------------------------------------------------------------------
    | NACVS System Configuration
    |----------------------------------------------------------------------
    */

    // The day dashboards count in ("today", "this month", daily bars). Times are stored in
    // UTC (APP_TIMEZONE); this only decides where a day starts: midnight in Addis Ababa.
    'timezone' => env('NACVS_TIMEZONE', 'Africa/Addis_Ababa'),

    // Certificate number prefix (ETH-YEAR-HEI-000001)
    'cert_prefix' => env('NACVS_CERT_PREFIX', 'ETH'),

    // Suspicious activity: checks of one number within an hour before the Ministry is shown a lead
    'fraud_lookup_threshold' => env('NACVS_FRAUD_THRESHOLD', 5),

    // Checks without an employer account, per address (PublicLookupGuard). After
    // `public_miss_limit` numbers that don't exist within 10 minutes the visitor waits.
    'public_checks_per_minute' => env('NACVS_PUBLIC_CHECKS_PER_MINUTE', 3),
    'public_checks_per_hour'   => env('NACVS_PUBLIC_CHECKS_PER_HOUR', 15),
    'public_checks_per_day'    => env('NACVS_PUBLIC_CHECKS_PER_DAY', 30),
    'public_miss_limit'        => env('NACVS_PUBLIC_MISS_LIMIT', 4),
    'public_miss_wait_minutes' => env('NACVS_PUBLIC_MISS_WAIT_MINUTES', 60),

    // Fraud reports one visitor may send per day
    'fraud_reports_per_day' => env('NACVS_FRAUD_REPORTS_PER_DAY', 5),

    // Max records per bulk Excel verification upload
    'max_bulk_records' => env('NACVS_MAX_BULK', 500),

    // Number of days a certificate email download link remains valid
    'certificate_download_expiry_days' => env('NACVS_CERTIFICATE_DOWNLOAD_EXPIRY_DAYS', 7),

    // Hours a newly invited staff account must wait, after setting its password, before it can
    // approve records (CredentialWorkflowService). 0 switches the wait off.
    'new_staff_wait_hours' => (int) env('NACVS_NEW_STAFF_WAIT_HOURS', 48),

    // Where employers send manual (non-Chapa) payments. Shown on the payment
    // instructions page — set the real values in .env before going live.
    'payment_accounts' => [
        'bank_name'          => env('NACVS_BANK_NAME', 'Commercial Bank of Ethiopia'),
        'bank_account_name'  => env('NACVS_BANK_ACCOUNT_NAME', 'Ministry of Education - NACVS'),
        'bank_account'       => env('NACVS_BANK_ACCOUNT', '1000123456789'),
        'bank_branch'        => env('NACVS_BANK_BRANCH', 'Main Branch, Addis Ababa'),
        'telebirr_merchant'  => env('NACVS_TELEBIRR_MERCHANT', 'NACVS2024'),
        'cbe_birr_merchant'  => env('NACVS_CBE_BIRR_MERCHANT', 'NACVS - Ministry of Education'),
        'mpesa_business'     => env('NACVS_MPESA_BUSINESS', '888777'),
    ],

    // Demo deployments: on start-up, reset the seeded demo accounts to demo_password
    // (see `php artisan nacvs:reset-demo-passwords`). Off by default in production.
    'demo_mode'     => (bool) env('NACVS_DEMO_MODE', env('APP_ENV') !== 'production'),
    'demo_password' => env('NACVS_DEMO_PASSWORD', 'admin123456'),

    // Official system name
    'name'    => env('NACVS_NAME', 'National Academic Credentials Verification System'),
    'acronym' => 'NACVS',
    'country' => 'Federal Democratic Republic of Ethiopia',
    'ministry' => 'Ministry of Education',
    'website'  => env('APP_URL', 'https://nacvs.gov.et'),
];
