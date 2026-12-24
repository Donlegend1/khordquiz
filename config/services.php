<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // Web billing. Create one Price per plan in the Stripe dashboard (monthly and
    // yearly as recurring prices, lifetime as a one-time price) and paste their
    // IDs here. The webhook endpoint is /stripe/webhook.
    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'prices' => [
            'monthly' => env('STRIPE_PRICE_MONTHLY'),
            'yearly' => env('STRIPE_PRICE_YEARLY'),
            'lifetime' => env('STRIPE_PRICE_LIFETIME'),
        ],
    ],

    // Web billing through Paddle Billing (used for new purchases when set; any
    // existing Stripe members keep being billed by Stripe). Create one Price per
    // plan in Paddle (monthly and yearly recurring, lifetime one-time). The free
    // trial (App\Support\Plans::TRIAL_DAYS, once per member) is applied at
    // checkout, whether or not the Paddle price has a trial of its own.
    // Webhook endpoint: /paddle/webhook — see PaddleWebhookController for the
    // events to subscribe it to.
    // Both key sets live in .env: APP_ENV=production uses the PADDLE_LIVE_*
    // values (live payments), every other environment — local included — uses
    // PADDLE_SANDBOX_* (no real card is ever charged). Sandbox API keys start
    // pdl_sdbx_ and client tokens test_; live ones pdl_live_ and live_.
    // Production still falls back to the older unprefixed PADDLE_* names.
    //
    // To try a real payment locally, set PADDLE_LOCAL_LIVE=true: local then uses
    // the live keys, but only together with PADDLE_LOCAL_TEST_PRICE (a cheap live
    // price every plan checks out with), never the real plan prices.
    'paddle' => (function (): array {
        $localLive = env('APP_ENV') === 'local' && env('PADDLE_LOCAL_LIVE', false) && filled(env('PADDLE_LOCAL_TEST_PRICE'));
        $live = env('APP_ENV') === 'production' || $localLive;
        $value = fn (string $name) => $live
            ? env("PADDLE_LIVE_{$name}", env("PADDLE_{$name}"))
            : env("PADDLE_SANDBOX_{$name}");

        return [
            'environment' => $live ? 'production' : 'sandbox',
            'client_token' => $value('CLIENT_TOKEN'),
            'api_key' => $value('API_KEY'),
            'webhook_secret' => $value('WEBHOOK_SECRET'),
            'prices' => [
                'monthly' => $value('PRICE_MONTHLY'),
                'yearly' => $value('PRICE_YEARLY'),
                'lifetime' => $value('PRICE_LIFETIME'),
            ],
            // Only with PADDLE_LOCAL_LIVE: every plan checks out with this live
            // test price instead. The plan the member picked is still tracked
            // (via the transaction's custom_data).
            'local_test_price' => $localLive ? env('PADDLE_LOCAL_TEST_PRICE') : null,
        ];
    })(),

    // Kingsleykhordpiano members get KhordQuiz included. See
    // App\Services\KingsleyKhordPiano\Client for the response shape expected.
    'kingsleykhordpiano' => [
        'base_url' => env('KKP_API_URL'),
        'token' => env('KKP_API_TOKEN'),
        // Lists subscribed members (paginated or not).
        'members_path' => env('KKP_MEMBERS_PATH', '/api/khord-quiz/members'),
        // Looks up one member by email; {email} is replaced (URL-encoded).
        'member_path' => env('KKP_MEMBER_PATH', '/api/khord-quiz/members/{email}'),
        // Members fetched and processed per chunk (sent as ?per_page=). 0 = API default.
        'per_page' => (int) env('KKP_PER_PAGE', 100),
        // KhordQuiz plan granted when the member's record doesn't map to one.
        'default_plan' => env('KKP_DEFAULT_PLAN', 'yearly'),
        'timeout' => (int) env('KKP_API_TIMEOUT', 8),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
