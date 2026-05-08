<?php

return [
    'audit' => [
        'hash_secret' => env('AUDIT_HASH_SECRET', 'change-me'),
    ],

    'nrb' => [
        // Verification provider:
        //   'smileid'  – Smile ID Enhanced KYC (recommended for Kenya)
        //   'korapay'  – Korapay identities API
        //   'fake'     – deterministic synthetic match (dev only)
        //   'noop'     – always returns "error" so the system degrades gracefully
        'driver'    => env('NRB_DRIVER', 'smileid'),

        // Smile ID (https://docs.usesmileid.com/server-to-server/php/products/individual-kyc/enhanced-kyc)
        'smileid'   => [
            'partner_id' => env('SMILEID_PARTNER_ID'),
            'api_key'    => env('SMILEID_API_KEY'),                 // base64-encoded API key from the portal
            // 0 = sandbox (testapi.smileidentity.com), 1 = production (api.smileidentity.com)
            'environment'=> env('SMILEID_ENV', '0'),
            'callback'   => env('SMILEID_CALLBACK', ''),            // optional callback URL for async jobs
        ],

        // Korapay (https://developers.korapay.com/docs/kenya-national-id-number)
        'korapay'   => [
            'base_url'   => env('KORAPAY_BASE_URL', 'https://api.korapay.com'),
            'secret_key' => env('KORAPAY_SECRET_KEY'),
            'endpoint'   => env('KORAPAY_KE_NID_PATH', '/merchant/api/v1/identities/ke/national-id'),
        ],

        'timeout'   => (int) env('NRB_API_TIMEOUT', 15),
        'cache_ttl' => (int) env('NRB_CACHE_TTL', 86400),

        // When true the canonical Employee row is auto-promoted to verified
        // on a successful match; otherwise we only record the result.
        'auto_verify_employee' => (bool) env('NRB_AUTO_VERIFY_EMPLOYEE', true),
    ],

    'features' => [
        '2fa_required_admin'         => (bool) env('FEATURE_2FA_REQUIRED_ADMIN', true),
        'yearly_submission_required' => (bool) env('FEATURE_YEARLY_SUBMISSION_REQUIRED', true),
    ],

    'national_id' => [
        'country' => 'KE',
        'min_len' => 7,
        'max_len' => 8,
    ],
];
