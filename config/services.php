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

    // Connexion via les reseaux sociaux (Laravel Socialite).
    // Le bouton d'un reseau n'apparait que si son client_id et son secret sont renseignes.
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
    ],

    // IndexNow : signale les pages modifiées à Bing et aux moteurs associés. Clé libre de 8 à 128 caractères (lettres, chiffres, tirets).
    'indexnow' => [
        'key' => env('INDEXNOW_KEY'),
    ],

    // Notifications push des applications mobiles (Firebase Cloud Messaging, API HTTP v1) : chemin du fichier JSON du compte de service.
    'fcm' => [
        'credentials' => env('FCM_CREDENTIALS'),
    ],

];
