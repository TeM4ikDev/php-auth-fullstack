<?php

declare(strict_types=1);

return [
    'url' => env('DEEPSEEK_URL', 'https://api.deepseek.com/chat/completions'),
    'api_key' => env('DEEPSEEK_API_KEY'),
    'model' => env('DEEPSEEK_MODEL', 'deepseek-flash'),
    'reasoning_effort' => env('DEEPSEEK_REASONING', 'none'),
    'timeout_seconds' => (int) env('DEEPSEEK_TIMEOUT_SECONDS', 30),
    'retry_delays_ms' => [500, 1500],
];
