<?php

namespace App\Services\JobAnalysis\Providers;

use App\Models\LlmSetting;
use App\Services\JobAnalysis\Exceptions\LlmRequestFailed;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * One LLM vendor's request and response shape.
 *
 * Subclasses say what to send and how to read the reply; the HTTP call and
 * its error handling are shared. Requests are not retried: they cost money
 * and a slow reply is more likely than a transient failure.
 */
abstract class LlmProvider
{
    private const CONNECT_TIMEOUT_SECONDS = 10;

    private const TIMEOUT_SECONDS = 90;

    /**
     * Send the prompt and return the model's text.
     *
     * @param  bool  $json  ask the provider for a JSON-only reply where it supports that
     *
     * @throws LlmRequestFailed
     */
    final public function complete(string $prompt, LlmSetting $settings, bool $json = true): string
    {
        $request = $this->buildRequest($prompt, $settings, $json);

        try {
            $response = Http::withHeaders($request['headers'])
                ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
                ->timeout(self::TIMEOUT_SECONDS)
                ->post($request['url'], $request['body']);
        } catch (ConnectionException $e) {
            throw new LlmRequestFailed('Could not reach the provider: '.$e->getMessage(), previous: $e);
        }

        if ($response->failed()) {
            throw new LlmRequestFailed('HTTP '.$response->status().' — '.Str::limit($response->body(), 800, ''));
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            throw new LlmRequestFailed('Provider did not return JSON: '.Str::limit($response->body(), 200, ''));
        }

        return $this->extractText($payload);
    }

    /**
     * @return array{url: string, headers: array<string, string>, body: array<string, mixed>}
     */
    abstract protected function buildRequest(string $prompt, LlmSetting $settings, bool $json): array;

    /**
     * @param  array<string, mixed>  $payload
     */
    abstract protected function extractText(array $payload): string;
}
