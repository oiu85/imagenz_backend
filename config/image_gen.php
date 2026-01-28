<?php

return [
    'provider' => env('IMAGE_GEN_PROVIDER', 'zai'),
    'zai' => [
        'api_key' => env('ZAI_API_KEY'),
        'base_url' => env('ZAI_BASE_URL', 'https://api.z.ai/api/paas/v4'),
        'timeout_seconds' => env('ZAI_TIMEOUT_SECONDS', 30),
    ],
    'cogview' => [
        'model' => env('ZAI_COGVIEW_MODEL', 'cogview-4-250304'),
        'size' => [
            'min' => 512,
            'max' => 2048,
            'divisible_by' => 32,
            'max_pixels' => 2 ** 22,
            'allow_custom' => true,
            'presets' => [
                '1024x1024',
            ],
        ],
    ],
    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        'model' => env('OPENAI_IMAGE_MODEL', 'gpt-image-1'),
        'timeout_seconds' => env('OPENAI_TIMEOUT_SECONDS', 30),
        'cache_ttl_seconds' => env('OPENAI_IMAGE_CACHE_TTL', 300),
    ],
    'limits' => [
        'requests_per_minute' => env('IMAGE_GEN_RPM', 10),
        'concurrent_jobs' => env('IMAGE_GEN_CONCURRENT', 2),
        'max_prompt_length' => env('IMAGE_GEN_MAX_PROMPT', 1000),
    ],
    'size' => [
        'min' => 1024,
        'max' => 2048,
        'divisible_by' => 32,
        'max_pixels' => 2 ** 22,
        'allow_custom' => true,
        'presets' => [
            '1024x1024',
            '1024x1536',
            '1536x1024',
        ],
    ],
    'polling' => [
        'initial_delay_seconds' => 3,
        'max_attempts' => 20,
        'in_progress_delays' => [3, 5, 8, 13, 21],
        'provider_backoff_seconds' => [10, 20, 40, 60],
    ],
    'storage' => [
        'disk' => env('IMAGE_GEN_STORAGE_DISK', env('FILESYSTEM_DISK', 'local')),
        'visibility' => env('IMAGE_GEN_VISIBILITY', 'public'),
        'signed_url_ttl_minutes' => env('IMAGE_GEN_SIGNED_URL_TTL', 60),
        'path_prefix' => env('IMAGE_GEN_PATH_PREFIX', 'image-jobs'),
        'delete_on_soft_delete' => env('IMAGE_GEN_DELETE_ON_DELETE', false),
    ],
];
