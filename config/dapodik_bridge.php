<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Fallback Credentials (Khusus Testing Lokal / WireGuard)
    |--------------------------------------------------------------------------
    | Di produksi, konfigurasi utama disimpan di tabel school_settings
    | (school_npsn + dapodik_bridge_key terenkripsi). Fallback .env hanya
    | aktif jika DAPODIK_BRIDGE_ALLOW_ENV_FALLBACK=true.
    */
    'allow_env_fallback' => (bool) env('DAPODIK_BRIDGE_ALLOW_ENV_FALLBACK', false),
    'fallback_npsn'      => env('DAPODIK_BRIDGE_NPSN'),
    'fallback_key'       => env('DAPODIK_BRIDGE_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Keamanan Signature & Rate Limit
    |--------------------------------------------------------------------------
    */
    'timestamp_tolerance' => (int) env('DAPODIK_BRIDGE_TIMESTAMP_TOLERANCE', 300),
    'rate_limit_per_min'  => (int) env('DAPODIK_BRIDGE_RATE_LIMIT', 120),
    'key_prefix'          => env('DAPODIK_BRIDGE_KEY_PREFIX', 'PRTL'),
];
