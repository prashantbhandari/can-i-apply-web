<?php

namespace App\Services\JobAnalysis\Providers;

use App\Models\LlmSetting;

/**
 * One adapter for OpenAI, OpenRouter, Groq, DeepSeek, Together, Mistral,
 * Ollama and LM Studio: they all mirror OpenAI's chat-completions shape and
 * only the base URL differs.
 *
 * No token limit is sent: newer OpenAI models reject max_tokens in favour of
 * max_completion_tokens, and the reply is a small JSON document.
 */
class OpenAiCompatibleProvider extends LlmProvider
{
    protected function buildRequest(string $prompt, LlmSetting $settings, bool $json): array
    {
        $baseUrl = rtrim($settings->base_url ?: ProviderCatalog::DEFAULT_BASE_URL, '/');

        $body = [
            'model' => $settings->model,
            'messages' => [['role' => 'user', 'content' => $prompt]],
        ];
        if ($json) {
            $body['response_format'] = ['type' => 'json_object'];
        }

        return [
            'url' => $baseUrl.'/chat/completions',
            'headers' => ['Authorization' => 'Bearer '.$settings->api_key],
            'body' => $body,
        ];
    }

    protected function extractText(array $payload): string
    {
        $choice = $payload['choices'][0] ?? null;

        if (is_array($choice) && is_string($choice['message']['content'] ?? null)) {
            return $choice['message']['content'];
        }

        return is_array($choice) && is_string($choice['text'] ?? null) ? $choice['text'] : '';
    }
}
