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

    // Database sumber user & unit (aplikasi sistem-user).
    'db_user' => [
        'enabled' => (bool) env('DB_USER_ENABLED', true),
        // Autentikasi aplikasi memakai kredensial db_user.users.
        'auth' => (bool) env('DB_USER_AUTH', true),
        // Role awal untuk akun db_user yang belum punya profil akses lokal.
        // Kosongkan untuk menolak login sampai admin menautkan akunnya.
        'default_role' => env('DB_USER_DEFAULT_ROLE', 'IT_STAFF'),
        // Buat profil akses otomatis saat login pertama (default: nonaktif).
        'auto_provision' => (bool) env('DB_USER_AUTO_PROVISION', false),
    ],

    // API master aset (aplikasi assets_rs).
    'assets_api' => [
        'url' => rtrim((string) env('ASSETS_API_URL', 'http://127.0.0.1:8000/api'), '/'),
        'username' => env('ASSETS_API_USERNAME', ''),
        'password' => env('ASSETS_API_PASSWORD', ''),
        // Env memakai milidetik (kompatibel dengan pm-it lama); Laravel memakai detik.
        'timeout' => max(1, (int) ceil(((int) env('ASSETS_API_TIMEOUT', 10000)) / 1000)),
        'web_url' => rtrim((string) env('ASSETS_WEB_URL', 'http://127.0.0.1:8000'), '/'),
        // Penulisan ke API produksi (create/update/delete aset) bisa dimatikan.
        'writes_enabled' => (bool) env('ASSETS_API_WRITES', true),
        // Sinkronisasi otomatis user ke assets_rs setelah CRUD (aksi manual tetap tersedia).
        'sync_users' => (bool) env('ASSETS_API_SYNC_USERS', false),
        // Aplikasi ini hanya mengelola satu tipe aset master. Dipakai endpoint
        // GET /api/assets/tipe/{tipe} di assets_rs.
        'asset_type' => (string) env('ASSETS_API_ASSET_TYPE', 'komputer'),
        'asset_type_name' => (string) env('ASSETS_API_ASSET_TYPE_NAME', 'F/A PERALATAN KOMPUTER'),
    ],

];
