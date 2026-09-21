<?php

namespace App\Services\JobAnalysis\Providers;

use App\Models\LlmSetting;

class GeminiProvider extends LlmProvider
{
    protected function buildRequest(string $prompt, LlmSetting $settings, bool $json): array
    {
        $body = ['contents' => [['parts' => [['text' => $prompt]]]]];
        if ($json) {
            $body['generationConfig'] = ['responseMimeType' => 'application/json'];
        }

        return [
            'url' => 'https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode($settings->model).':generateContent',
            'headers' => ['x-goog-api-key' => (string) $settings->api_key],
            'body' => $body,
        ];
    }

    protected function extractText(array $payload): string
    {
        return collect($payload['candidates'] ?? [])
            ->flatMap(fn (mixed $candidate): array => is_array($candidate) ? ($candidate['content']['parts'] ?? []) : [])
            ->map(fn (mixed $part): string => is_array($part) && is_string($part['text'] ?? null) ? $part['text'] : '')
            ->implode('');
    }
}
