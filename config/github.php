<?php

declare(strict_types=1);

return [
    'org' => env('GITHUB_ORG', 'he4rt'),
    'token' => env('GITHUB_TOKEN'),
    'per_page' => 100,
    'metadata_ttl' => (int) env('GITHUB_METADATA_TTL', 604800), // 7 dias
];
