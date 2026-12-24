<?php

return [
    'admin_whatsapp' => preg_replace('/\D+/', '', (string) env('VITA_ADMIN_WHATSAPP', '')),

    'plans' => [
        'free' => [
            'label' => 'Free Plan',
            'multiplier' => 1,
            'ai_daily_tokens' => (int) env('VITA_FREE_AI_DAILY_TOKENS', 60000),
        ],
        'pro' => [
            'label' => 'Pro Plan',
            'multiplier' => 5,
        ],
        'ultra' => [
            'label' => 'Ultra Plan',
            'multiplier' => 10,
        ],
    ],
];
