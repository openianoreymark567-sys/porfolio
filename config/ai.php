<?php
// AI Configuration - Multiple Providers Supported
// ============================================================
// Provider options: 'gemini', 'ollama', 'openrouter', 'smart'
// 'smart' = local smart mode (no API key needed, uses database data)
// ============================================================

return [
    // Active provider: 'gemini', 'ollama', 'openrouter', or 'smart'
    'provider' => 'smart',

    // --- Google Gemini (Free Tier) ---
    // Get free API key: https://aistudio.google.com/apikey
    'gemini' => [
        'api_key' => '',
        'model' => 'gemini-2.0-flash',
        'max_tokens' => 1024,
        'temperature' => 0.7,
    ],

    // --- Ollama (Local Open Source) ---
    // Install Ollama: https://ollama.com
    // Then run: ollama pull llama3.2
    'ollama' => [
        'host' => 'http://localhost:11434',
        'model' => 'llama3.2',
        'max_tokens' => 1024,
        'temperature' => 0.7,
    ],

    // --- OpenRouter (Multi-Model) ---
    // Get free API key: https://openrouter.ai
    // Many free models available (mistral, llama, etc.)
    'openrouter' => [
        'api_key' => '',
        'model' => 'mistralai/mistral-7b-instruct:free',
        'max_tokens' => 1024,
        'temperature' => 0.7,
    ],

    // --- Smart Mode Settings ---
    'smart' => [
        'max_tokens' => 500,
        'temperature' => 0.7,
    ],
];
