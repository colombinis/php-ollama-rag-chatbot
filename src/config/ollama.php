<?php

return [
    /*
    | Ollama configuration
    | Set OLLAMA_BASE_URL env var to change the endpoint (default: http://localhost:11434)
    | Set OLLAMA_MODEL to change the model (default: llama3.2)
    | Set OLLAMA_MOCK=true to run without Ollama (returns mock responses)
    */
    'base_url' => env('OLLAMA_BASE_URL', 'http://localhost:11434'),
    'model' => env('OLLAMA_MODEL', 'llama3.2'),
    'embedding_model' => env('OLLAMA_EMBEDDING_MODEL', 'nomic-embed-text'),
    'mock' => env('OLLAMA_MOCK', filter_var(env('OLLAMA_MOCK') ?? true, FILTER_VALIDATE_BOOLEAN)),
    'temperature' => 0.5,
    'max_tokens' => 512,
    // Request timeout (seconds). Can be set as number or with 's' suffix, e.g. '300s'.
    'timeout' => env('OLLAMA_CLIENT_TIMEOUT', env('OLLAMA_REQUEST_TIMEOUT', 60)),
];
