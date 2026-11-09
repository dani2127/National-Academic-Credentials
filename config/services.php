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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Chatbot AI layer (App\Services\Chatbot\GroqClient, ChatbotService::askAi)
    'groq' => [
        'api_key' => env('GROQ_API_KEY'),
        'url'     => env('GROQ_API_URL', 'https://api.groq.com/openai/v1/chat/completions'),
        // llama-3.1-8b-instant was retired by Groq (November 2026: "model_not_found")
        'model'   => env('GROQ_MODEL', 'qwen/qwen3.8-27b'),
        // The AI call runs inside a web request and the server has few workers: never let
        // AI calls take more than this many at once
        'max_parallel' => (int) env('GROQ_MAX_PARALLEL', 2),
        // Spending limits: AI answers per conversation per day, and tokens per day for the site
        'per_conversation_daily' => (int) env('GROQ_PER_CONVERSATION_DAILY', 15),
        'daily_token_budget'     => (int) env('GROQ_DAILY_TOKEN_BUDGET', 200000),
    ],

    // Chatbot AI for Amharic questions (App\Services\Chatbot\GeminiClient); Groq answers
    // English. Each one stands in for the other while it is down or not configured.
    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'url'     => env('GEMINI_API_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'model'   => env('GEMINI_MODEL', 'gemini-flash-lite-latest'),
        'max_parallel'       => (int) env('GEMINI_MAX_PARALLEL', 2),
        'daily_token_budget' => (int) env('GEMINI_DAILY_TOKEN_BUDGET', 200000),
    ],

    // Chat conversations (and their tickets) are deleted after this many days (model:prune)
    'chatbot' => [
        'retention_days' => (int) env('CHATBOT_RETENTION_DAYS', 90),
    ],

    'chapa' => [
        'base_url' => env('CHAPA_BASE_URL', 'https://api.chapa.co/v1'),
        'secret_key' => env('CHAPA_SECRET_KEY'),
        'public_key' => env('CHAPA_PUBLIC_KEY'),
        'webhook_secret' => env('CHAPA_WEBHOOK_SECRET'),
        // Test mode only until the business is verified; set true to accept live keys
        'allow_live' => (bool) env('CHAPA_ALLOW_LIVE', false),
    ],

];
