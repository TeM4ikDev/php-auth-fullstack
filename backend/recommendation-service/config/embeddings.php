<?php

declare(strict_types=1);

return [
    'url' => env('EMBEDDINGS_URL', 'http://embeddings:80'),
    'timeout_seconds' => (int) env('EMBEDDINGS_TIMEOUT_SECONDS', 30),
    'dimensions' => 384,
    'batch_size' => 8,
];
