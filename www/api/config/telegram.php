<?php


return [
    'bot_api_key' => env('TELEGRAM_BOT_API_KEY'),
    'public_id' => env('TELEGRAM_PUBLIC_ID'),
    'system_group_id' => env('TELEGRAM_SYSTEM_GROUP_ID'),
    'webhook_token' => env('TELEGRAM_WEBHOOK_TOKEN'),
    'webhook_url' => env('BOT_RELAY_WEBHOOK_URL'),
    'relay_base_url' => env('BOT_RELAY_BASE_URL'),
    'relay_auth_header' => env('BOT_RELAY_AUTH_HEADER', 'X-Relay-Auth'),
    'relay_auth_secret' => env('BOT_RELAY_AUTH_SECRET'),
];
