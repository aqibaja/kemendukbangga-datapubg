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

    'google_script' => [
        'qr_attendance' => env('QR_ATTENDANCE_SCRIPT_URL'),
        'apel_senin' => env('APEL_SENIN_SCRIPT_URL'),
        'voting_asn_keren' => env('VOTING_ASN_KEREN_SCRIPT_URL'),
        'skp_desa' => env('SKP_DESA_SCRIPT_URL'),
    ],

    // Pembacaan Surat Tugas dengan AI (OpenRouter gratis, auto-fallback antar model)
    'openrouter' => [
        'key' => env('OPENROUTER_API_KEY'),
        'models' => array_values(array_filter(array_map('trim', explode(',', (string) env(
            'OPENROUTER_MODELS',
            'nvidia/nemotron-3.5-super-vl:free,google/gemma-4-31b-it:free,nvidia/nemotron-3-nano-omni-30b-a3b-reasoning:free,particle-ai/particle-1:free,google/gemma-4-26b-a4b-it:free'
        ))))),
        'text_models' => array_values(array_filter(array_map('trim', explode(',', (string) env(
            'OPENROUTER_TEXT_MODELS',
            'nvidia/nemotron-3.5-super-vl:free,nvidia/nemotron-3.5-lightning:free,nvidia/nemotron-3-ultra-550b-a55b:free'
        ))))),
    ],

];
