<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Firebase Cloud Messaging (FCM HTTP v1) Configuration
    |--------------------------------------------------------------------------
    */
    'enabled' => env('FIREBASE_ENABLED', true),

    'project_id' => env('FIREBASE_PROJECT_ID', 'africrew'),

    /*
    |--------------------------------------------------------------------------
    | Service Account Credentials
    |--------------------------------------------------------------------------
    | Recommended: place your downloaded Firebase service-account JSON at
    | storage/app/firebase/service-account.json (or set FIREBASE_CREDENTIALS).
    | Alternatively, set FIREBASE_CLIENT_EMAIL and FIREBASE_PRIVATE_KEY in .env.
    */
    'credentials' => env('FIREBASE_CREDENTIALS', storage_path('app/firebase/service-account.json')),

    'client_email' => env('FIREBASE_CLIENT_EMAIL', ''),
    'private_key' => env('FIREBASE_PRIVATE_KEY', ''),

    'android_channel_id' => env('FIREBASE_ANDROID_CHANNEL_ID', 'africrew_default'),
];
