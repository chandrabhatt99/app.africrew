<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Paystack API Keys
    |--------------------------------------------------------------------------
    | Set your Public and Secret keys from your Paystack Dashboard (Settings > API Keys)
    | Test keys start with pk_test_ / sk_test_
    | Live keys start with pk_live_ / sk_live_
    */
    'public_key' => env('PAYSTACK_PUBLIC_KEY', ''),
    'secret_key' => env('PAYSTACK_SECRET_KEY', ''),

    /*
    |--------------------------------------------------------------------------
    | Paystack API Base URL
    |--------------------------------------------------------------------------
    */
    'payment_url' => env('PAYSTACK_PAYMENT_URL', 'https://api.paystack.co'),

    /*
    |--------------------------------------------------------------------------
    | Merchant Email Address
    |--------------------------------------------------------------------------
    */
    'merchant_email' => env('PAYSTACK_MERCHANT_EMAIL', env('MAIL_FROM_ADDRESS', 'info@africrew.com')),

    /*
    |--------------------------------------------------------------------------
    | Default Currency
    |--------------------------------------------------------------------------
    | Options: KES, NGN, GHS, ZAR, USD
    */
    'currency' => env('PAYSTACK_CURRENCY', 'KES'),

    /*
    |--------------------------------------------------------------------------
    | Webhook Signature Secret
    |--------------------------------------------------------------------------
    */
    'webhook_secret' => env('PAYSTACK_WEBHOOK_SECRET', env('PAYSTACK_SECRET_KEY', '')),
];
