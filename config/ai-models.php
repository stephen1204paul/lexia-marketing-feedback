<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Model
    |--------------------------------------------------------------------------
    |
    | The default model used when a team has not configured a preference.
    |
    */

    'default' => env('AI_DEFAULT_MODEL', 'anthropic/claude-sonnet-4-20250514'),

    /*
    |--------------------------------------------------------------------------
    | Providers
    |--------------------------------------------------------------------------
    |
    | Each provider has an API key, base URL, and list of available models.
    | Models are keyed as "provider/model-id" throughout the application.
    |
    */

    'providers' => [

        'anthropic' => [
            'label' => 'Anthropic',
            'api_key' => env('ANTHROPIC_API_KEY'),
            'base_url' => 'https://api.anthropic.com/v1',
            'models' => [
                'claude-sonnet-4-20250514' => [
                    'label' => 'Claude Sonnet 4',
                    'vision' => true,
                    'max_tokens' => 4096,
                ],
                'claude-opus-4-20250514' => [
                    'label' => 'Claude Opus 4',
                    'vision' => true,
                    'max_tokens' => 4096,
                ],
                'claude-haiku-4-5-20251001' => [
                    'label' => 'Claude Haiku 4.5',
                    'vision' => true,
                    'max_tokens' => 4096,
                ],
            ],
        ],

        'openrouter' => [
            'label' => 'OpenRouter',
            'api_key' => env('OPENROUTER_API_KEY'),
            'base_url' => 'https://openrouter.ai/api/v1',
            'models' => [
                'google/gemini-2.5-pro-preview' => [
                    'label' => 'Gemini 2.5 Pro',
                    'vision' => true,
                    'max_tokens' => 4096,
                ],
                'google/gemini-2.5-flash-preview' => [
                    'label' => 'Gemini 2.5 Flash',
                    'vision' => true,
                    'max_tokens' => 4096,
                ],
                'openai/gpt-4o' => [
                    'label' => 'GPT-4o',
                    'vision' => true,
                    'max_tokens' => 4096,
                ],
                'openai/gpt-4o-mini' => [
                    'label' => 'GPT-4o Mini',
                    'vision' => true,
                    'max_tokens' => 4096,
                ],
                'meta-llama/llama-4-maverick' => [
                    'label' => 'Llama 4 Maverick',
                    'vision' => true,
                    'max_tokens' => 4096,
                ],
                'deepseek/deepseek-r1' => [
                    'label' => 'DeepSeek R1',
                    'vision' => true,
                    'max_tokens' => 4096,
                ],
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Image Generation
    |--------------------------------------------------------------------------
    |
    | Configuration for AI image generation models.
    |
    */

    'image_generation' => [
        'default' => env('AI_IMAGE_GENERATION_MODEL', 'openrouter/google/gemini-2.0-flash-exp:free'),
        'models' => [
            'openrouter/google/gemini-2.0-flash-exp:free' => [
                'label' => 'Gemini 2.0 Flash (Image Gen)',
                'max_tokens' => 8192,
                'timeout' => 120,
            ],
        ],
    ],

];
