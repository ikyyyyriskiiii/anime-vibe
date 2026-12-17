<?php

return [

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'jikan' => [
        'url' => env('JIKAN_URL', 'https://api.jikan.moe/v4/'),
        'timeout' => (int) env('JIKAN_TIMEOUT', 10),
    ],

    'anilist' => [
        'url' => env('ANILIST_URL', 'https://graphql.anilist.co'),
        'timeout' => (int) env('ANILIST_TIMEOUT', 10),
    ],

    // true = AniList dipakai sebagai cadangan otomatis saat Jikan gagal.
    // false = hanya Jikan (berguna untuk melihat kondisi Jikan saja).
    'anilist_fallback' => (bool) env('ANILIST_FALLBACK', true),

    'auto_catalog' => (bool) env('AUTO_CATALOG', true),

];
