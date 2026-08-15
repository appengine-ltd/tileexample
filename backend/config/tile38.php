<?php

declare(strict_types=1);

return [
    'host' => env('TILE38_HOST', '127.0.0.1'),
    'port' => (int) env('TILE38_PORT', 9851),

    'webhook_url' => env('TILE38_WEBHOOK_URL', 'http://app:8000/api/hooks/tile38'),
];
