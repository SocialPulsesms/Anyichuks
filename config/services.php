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

    'gemini' => [
        'key' => (function() {
            if (file_exists(base_path('.env'))) {
                $lines = file(base_path('.env'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                foreach ($lines as $line) {
                    if (str_starts_with(trim($line), 'GEMINI_API_KEY=')) {
                        $parts = explode('=', $line, 2);
                        return trim($parts[1] ?? '', "\"' ");
                    }
                }
            }
            return env('GEMINI_API_KEY');
        })(),
    ],

    'admin' => [
        'password' => (function() {
            if (file_exists(base_path('.env'))) {
                $lines = file(base_path('.env'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                foreach ($lines as $line) {
                    $t = trim($line);
                    if (str_starts_with($t, 'ADMIN_PASSWORD=')) {
                        $val = trim(substr($t, strlen('ADMIN_PASSWORD=')));
                        if (strlen($val) >= 2 && (($val[0] === '"' && $val[strlen($val) - 1] === '"') || ($val[0] === "'" && $val[strlen($val) - 1] === "'"))) {
                            return substr($val, 1, -1);
                        }
                        return $val;
                    }
                }
            }
            return env('ADMIN_PASSWORD', 'anyichuks2026');
        })(),
    ],

    'war_room' => [
        'password' => (function() {
            if (file_exists(base_path('.env'))) {
                $lines = file(base_path('.env'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                foreach ($lines as $line) {
                    $t = trim($line);
                    if (str_starts_with($t, 'WAR_ROOM_PASSWORD=')) {
                        $val = trim(substr($t, strlen('WAR_ROOM_PASSWORD=')));
                        if (strlen($val) >= 2 && (($val[0] === '"' && $val[strlen($val) - 1] === '"') || ($val[0] === "'" && $val[strlen($val) - 1] === "'"))) {
                            return substr($val, 1, -1);
                        }
                        return $val;
                    }
                }
            }
            return env('WAR_ROOM_PASSWORD', '');
        })(),
    ],

    'media' => [
        'gemini_key' => env('MONITORING_AI_API_KEY'),
        'news_key' => env('NEWS_PROVIDER_API_KEY'),
        'youtube_key' => env('YOUTUBE_API_KEY'),
        'twitter_token' => env('TWITTER_BEARER_TOKEN'),
        'facebook_token' => env('FACEBOOK_ACCESS_TOKEN'),
        'instagram_token' => env('INSTAGRAM_ACCESS_TOKEN'),
        'instagram_user_id' => env('INSTAGRAM_USER_ID'),
        'tiktok_token' => env('TIKTOK_ACCESS_TOKEN'),
    ],

    'voice_relay' => [
        'url'    => env('VOICE_RELAY_URL', 'http://127.0.0.1:8765'),
        'secret' => env('VOICE_RELAY_SECRET', ''),
    ],

];
