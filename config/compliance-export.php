<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Signing
    |--------------------------------------------------------------------------
    | Reports are sealed with an HMAC-SHA256 signature over a SHA-256 hash
    | chain of their records, so an auditor can prove the export was not
    | altered after it was generated. Keep this key secret and stable —
    | changing it invalidates previously issued reports.
    */
    'signing' => [
        'key' => env('COMPLIANCE_SIGNING_KEY'), // falls back to APP_KEY
    ],

    /*
    |--------------------------------------------------------------------------
    | Sources
    |--------------------------------------------------------------------------
    | Where audit records are pulled from. Adapters activate only if their
    | underlying package is installed, so there are no hard dependencies.
    */
    'default_source' => env('COMPLIANCE_SOURCE', 'activitylog'),

    'sources' => [
        'activitylog' => \Mohammed94\ComplianceExport\Sources\ActivityLogSource::class,
        'ai-ledger'   => \Mohammed94\ComplianceExport\Sources\AiLedgerSource::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Redaction rules
    |--------------------------------------------------------------------------
    | Map a field-name fragment (matched case-insensitively, by substring)
    | to a strategy: "email", "partial", "hash", "mask" or "redact".
    | The first matching rule wins, so list more specific fragments first.
    */
    'redaction' => [
        'rules' => [
            'email'       => 'email',
            'phone'       => 'partial',
            'password'    => 'redact',
            'secret'      => 'redact',
            'token'       => 'redact',
            'api_key'     => 'redact',
            'ssn'         => 'hash',
            'national_id' => 'hash',
            'credit_card' => 'partial',
            'iban'        => 'partial',
            'address'     => 'mask',
            'first_name'  => 'mask',
            'last_name'   => 'mask',
            'dob'         => 'mask',
        ],
    ],

];
