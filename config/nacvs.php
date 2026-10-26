<?php

return [
    /*
    |----------------------------------------------------------------------
    | NACVS System Configuration
    |----------------------------------------------------------------------
    */

    // Certificate number prefix (ETH-YEAR-HEI-000001)
    'cert_prefix' => env('NACVS_CERT_PREFIX', 'ETH'),

    // Fraud detection: max lookups per cert per hour before auto-flag
    'fraud_lookup_threshold' => env('NACVS_FRAUD_THRESHOLD', 5),

    // Max records per bulk Excel verification upload
    'max_bulk_records' => env('NACVS_MAX_BULK', 500),

    // Number of days a certificate email download link remains valid
    'certificate_download_expiry_days' => env('NACVS_CERTIFICATE_DOWNLOAD_EXPIRY_DAYS', 7),

    // Official system name
    'name'    => env('NACVS_NAME', 'National Academic Credentials Verification System'),
    'acronym' => 'NACVS',
    'country' => 'Federal Democratic Republic of Ethiopia',
    'ministry' => 'Ministry of Education',
    'website'  => env('APP_URL', 'https://nacvs.gov.et'),
];
