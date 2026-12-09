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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Payments (docs/04). The public key goes to the browser; the others never do.
    'mercadopago' => [
        'access_token' => env('MP_ACCESS_TOKEN'),
        'public_key' => env('MP_PUBLIC_KEY'),
        'webhook_secret' => env('MP_WEBHOOK_SECRET'),
    ],

    // Shipping (docs/05 §5.1): SHIPPING_PROVIDER=melhorenvio|correios
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret' => env('TURNSTILE_SECRET_KEY'),
    ],

    'shipping' => [
        'provider' => env('SHIPPING_PROVIDER', 'melhorenvio'),
        'origin_cep' => env('SHIPPING_ORIGIN_CEP'),
        // Store address for return labels (Melhor Envio "to").
        'origin' => [
            'address' => env('SHIPPING_ORIGIN_STREET'),
            'number' => env('SHIPPING_ORIGIN_NUMBER'),
            'district' => env('SHIPPING_ORIGIN_DISTRICT'),
            'city' => env('SHIPPING_ORIGIN_CITY'),
            'state_abbr' => env('SHIPPING_ORIGIN_STATE'),
            'phone' => env('SHIPPING_ORIGIN_PHONE'),
        ],
    ],

    'melhorenvio' => [
        'token' => env('MELHORENVIO_TOKEN'),
        'env' => env('MELHORENVIO_ENV', 'sandbox'),
        // Required by Melhor Envio: app name + support e-mail.
        'user_agent' => env('MELHORENVIO_USER_AGENT', env('APP_NAME', 'Loja').' ('.env('MAIL_FROM_ADDRESS', 'contato@example.com').')'),
    ],

    'correios' => [
        'user' => env('CORREIOS_USER'),
        'access_code' => env('CORREIOS_ACCESS_CODE'),
        'postcard' => env('CORREIOS_POSTCARD'),
        'contract' => env('CORREIOS_CONTRACT'),
        'dr' => env('CORREIOS_DR'),
        'env' => env('CORREIOS_ENV', 'sandbox'),
        'pac_code' => env('CORREIOS_PAC_CODE', '03298'),
        'sedex_code' => env('CORREIOS_SEDEX_CODE', '03220'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
    ],

];
