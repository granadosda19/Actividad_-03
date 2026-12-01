<?php

return [
    'header' => env('API_KEY_HEADER', 'X-API-Key'),
    'rate_limit_per_minute' => (int) env('API_KEY_RATE_LIMIT', 60),
];
