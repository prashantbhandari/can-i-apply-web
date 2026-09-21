<?php

namespace App\Services\JobAnalysis\Providers;

use App\Models\LlmSetting;

class AnthropicProvider extends LlmProvider
{
    protected function buildRequest(string $prompt, LlmSetting $settings, bool $json): array
    {
        return [
            'url' => 'https://api.anthropic.com/v1/messages',
            'headers' => [
                'x-api-key' => (string) $settings->api_key,
                'anthropic-version' => '2023-06-01',
            ],
            'body' => [
                'model' => $settings->model,
                'max_tokens' => 4096,
                'messages' => [['role' => 'user', 'content' => $prompt]],
            ],
        ];
    }

    protected function extractText(array $payload): string
    {
        return collect($payload['content'] ?? [])
            ->map(fn (mixed $block): string => is_array($block) && is_string($block['text'] ?? null) ? $block['text'] : '')
            ->implode('');
    }
}
