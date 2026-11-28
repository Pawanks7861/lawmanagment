<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Authorized external provider allowlist (SSRF protection)
    |--------------------------------------------------------------------------
    | Only HTTPS hosts listed here may be used by the authorized_external adapter.
    | Leave empty to force "pending configuration" (no live calls).
    */
    'external_allowed_hosts' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('COURT_PROVIDER_ALLOWED_HOSTS', ''))
    ))),

    'http_timeout_seconds' => (int) env('COURT_PROVIDER_HTTP_TIMEOUT', 15),

    // Production defaults to false; local/staging may enable mock via env.
    'mock_enabled' => (bool) env(
        'COURT_PROVIDER_MOCK_ENABLED',
        env('APP_ENV', 'production') !== 'production'
    ),

    /*
    | Never label mock/manual/file as live court data in production UI.
    */
    'production_live_providers' => [
        'authorized_external',
    ],
];
