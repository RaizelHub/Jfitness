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
        'templates' => [
            'verification' => env('RESEND_TEMPLATE_VERIFICATION'),
            'welcome' => env('RESEND_TEMPLATE_WELCOME'),
            'password_reset' => env('RESEND_TEMPLATE_PASSWORD_RESET'),
            'payment_confirmed' => env('RESEND_TEMPLATE_PAYMENT_CONFIRMED'),
            'payment_rejected' => env('RESEND_TEMPLATE_PAYMENT_REJECTED'),
            'membership_activated' => env('RESEND_TEMPLATE_MEMBERSHIP_ACTIVATED'),
            'membership_expiring' => env('RESEND_TEMPLATE_MEMBERSHIP_EXPIRING'),
            'membership_expired' => env('RESEND_TEMPLATE_MEMBERSHIP_EXPIRED'),
            'booking_confirmed' => env('RESEND_TEMPLATE_BOOKING_CONFIRMED'),
            'booking_cancelled' => env('RESEND_TEMPLATE_BOOKING_CANCELLED'),
            'session_reminder' => env('RESEND_TEMPLATE_SESSION_REMINDER'),
            'digital_receipt' => env('RESEND_TEMPLATE_DIGITAL_RECEIPT'),
        ],
        'welcome_requires_dashboard_url' => env('RESEND_WELCOME_REQUIRES_DASHBOARD_URL', false),
        'payment_notice' => env('RESEND_PAYMENT_NOTICE', 'digital-receipt'),
        'password_reset_from' => env('RESEND_PASSWORD_RESET_FROM_ADDRESS'),
        'password_reset_untracked' => env('RESEND_PASSWORD_RESET_CLICK_TRACKING_DISABLED', false),
        'webhook_secret' => env('RESEND_WEBHOOK_SECRET'),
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

];
