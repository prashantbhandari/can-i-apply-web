<?php

namespace App\Services\JobAnalysis\Providers;

/**
 * Static metadata for the supported LLM providers, used by the settings form.
 * Ported from the browser extension's profile.js.
 */
final class ProviderCatalog
{
    /**
     * @var array<string, array{label: string, needsBaseUrl: bool, defaultModel: string}>
     */
    public const PROVIDERS = [
        'anthropic' => ['label' => 'Anthropic', 'needsBaseUrl' => false, 'defaultModel' => 'claude-sonnet-5'],
        'gemini' => ['label' => 'Google Gemini', 'needsBaseUrl' => false, 'defaultModel' => 'gemini-flash-latest'],
        'openai-compatible' => ['label' => 'OpenAI-compatible', 'needsBaseUrl' => true, 'defaultModel' => 'gpt-5'],
    ];

    /**
     * Base-URL presets for OpenAI-compatible endpoints. The field stays
     * editable, so any compatible server works.
     *
     * @var array<string, array{label: string, baseUrl: string}>
     */
    public const OPENAI_PRESETS = [
        'openai' => ['label' => 'OpenAI', 'baseUrl' => 'https://api.openai.com/v1'],
        'openrouter' => ['label' => 'OpenRouter', 'baseUrl' => 'https://openrouter.ai/api/v1'],
        'groq' => ['label' => 'Groq', 'baseUrl' => 'https://api.groq.com/openai/v1'],
        'deepseek' => ['label' => 'DeepSeek', 'baseUrl' => 'https://api.deepseek.com/v1'],
        'together' => ['label' => 'Together', 'baseUrl' => 'https://api.together.xyz/v1'],
        'mistral' => ['label' => 'Mistral', 'baseUrl' => 'https://api.mistral.ai/v1'],
        'ollama' => ['label' => 'Ollama (local)', 'baseUrl' => 'http://localhost:11434/v1'],
        'lmstudio' => ['label' => 'LM Studio (local)', 'baseUrl' => 'http://localhost:1234/v1'],
        'custom' => ['label' => 'Custom…', 'baseUrl' => ''],
    ];

    public const DEFAULT_BASE_URL = 'https://api.openai.com/v1';
}
