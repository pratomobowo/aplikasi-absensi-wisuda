<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'google_maps' => [
        'api_key' => env('GOOGLE_MAPS_API_KEY'),
    ],

    'siakad' => [
        'url' => env('SIAKAD_API_URL'),
        'app_key' => env('SIAKAD_APP_KEY'),
        'secret_key' => env('SIAKAD_SECRET_KEY'),

        // API membatasi jumlah request (HTTP 429). Request web hanya mencoba sebentar;
        // proses background (job/command) boleh menunggu jauh lebih lama.
        'page_delay_ms' => (int) env('SIAKAD_PAGE_DELAY_MS', 300),
        // Jumlah halaman yang diminta bersamaan. Jumlah request tetap sama, hanya waktunya yang dipadatkan.
        'concurrency' => (int) env('SIAKAD_CONCURRENCY', 4),
        'max_attempts' => (int) env('SIAKAD_MAX_ATTEMPTS', 4),
        'retry_delay_ms' => (int) env('SIAKAD_RETRY_DELAY_MS', 3000),
        'job_max_attempts' => (int) env('SIAKAD_JOB_MAX_ATTEMPTS', 8),
        'job_retry_delay_ms' => (int) env('SIAKAD_JOB_RETRY_DELAY_MS', 15000),
        'photo_retry_delay_ms' => (int) env('SIAKAD_PHOTO_RETRY_DELAY_MS', 2000),
    ],

    // Login lewat SSO USB YPKP (OpenID Connect). Tombol SSO baru muncul bila client id dan secret terisi.
    'sso' => [
        'issuer' => env('SSO_ISSUER', 'https://sso.usbypkp.ac.id'),
        'client_id' => env('SSO_CLIENT_ID'),
        'client_secret' => env('SSO_CLIENT_SECRET'),
        'redirect' => env('SSO_REDIRECT_URI'),          // kosong: {APP_URL}/sso/callback
        'logout_redirect' => env('SSO_LOGOUT_REDIRECT_URI'), // kosong: {APP_URL}
        'scopes' => env('SSO_SCOPES', 'openid profile email kampus'),
        'auth_method' => env('SSO_AUTH_METHOD', 'client_secret_basic'),
        // Nilai klaim "peran_sso" (pengguna | admin | superadmin) yang otomatis jadi admin aplikasi ini.
        // Bawaan admin dan superadmin; pisahkan dengan koma, kosongkan untuk mematikan.
        'admin_roles' => env('SSO_ADMIN_ROLES', 'admin,superadmin'),
    ],

    'foto' => [
        'base_url' => env('FOTO_BASE_URL', 'https://siforter.usbypkp.ac.id/uploads/univsanggabuana/fotomhs/thumb'),
    ],

];
