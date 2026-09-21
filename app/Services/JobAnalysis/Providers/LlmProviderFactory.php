<?php

namespace App\Services\JobAnalysis\Providers;

use InvalidArgumentException;

class LlmProviderFactory
{
    public function make(string $provider): LlmProvider
    {
        return match ($provider) {
            'anthropic' => new AnthropicProvider,
            'gemini' => new GeminiProvider,
            'openai-compatible' => new OpenAiCompatibleProvider,
            default => throw new InvalidArgumentException("Unknown LLM provider [{$provider}]."),
        };
    }
}
