<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default SMS Provider
    |--------------------------------------------------------------------------
    | Supported providers: "africastalking", "twilio", "log"
    | In production, Africa's Talking is the primary carrier-direct route in Kenya.
    */
    'default' => env('SMS_DEFAULT_PROVIDER', 'africastalking'),

    /*
    |--------------------------------------------------------------------------
    | SMS Master Switch
    |--------------------------------------------------------------------------
    | When disabled, messages are logged instead of charged/dispatched.
    */
    'enabled' => env('SMS_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Default Sender ID
    |--------------------------------------------------------------------------
    | Approved Alphanumeric Sender ID (e.g., "AFRICREW") or leave empty for default.
    */
    'sender_id' => env('SMS_SENDER_ID', 'AFRICREW'),

    /*
    |--------------------------------------------------------------------------
    | Gateway Providers Configuration
    |--------------------------------------------------------------------------
    */
    'providers' => [
        'africastalking' => [
            'username' => env('AT_USERNAME', 'africrew'),
            'api_key' => env('AT_API_KEY', ''),
            'from' => env('SMS_SENDER_ID', 'AFRICREW'),
            'currency' => 'KES',
        ],

        'twilio' => [
            'sid' => env('TWILIO_SID', ''),
            'token' => env('TWILIO_AUTH_TOKEN', ''),
            'from' => env('TWILIO_NUMBER', ''),
            'currency' => 'USD',
        ],

        'log' => [
            'channel' => env('LOG_CHANNEL', 'stack'),
        ],
    ],
];
