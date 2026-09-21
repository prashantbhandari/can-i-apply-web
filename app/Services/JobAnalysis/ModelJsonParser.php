<?php

namespace App\Services\JobAnalysis;

/**
 * Recovers a JSON object from raw model output.
 *
 * Handles clean JSON, ```json fences, leading or trailing prose, and a reply
 * that starts after an already-consumed opening brace.
 */
final class ModelJsonParser
{
    /**
     * @return array<string, mixed>|null null when no JSON object could be recovered
     */
    public function parse(?string $text): ?array
    {
        $text = trim((string) $text);
        if ($text === '') {
            return null;
        }

        $text = trim((string) preg_replace(['/^```(?:json)?\s*/i', '/\s*```$/'], '', $text));

        $open = strpos($text, '{');
        $close = strrpos($text, '}');

        $candidates = [$text];
        if (! str_starts_with($text, '{')) {
            $candidates[] = '{'.$text;
        }
        if ($open !== false && $close !== false && $close > $open) {
            $candidates[] = substr($text, $open, $close - $open + 1);
        }
        if (! str_starts_with($text, '{') && $close !== false) {
            $candidates[] = '{'.substr($text, 0, $close + 1);
        }

        foreach ($candidates as $candidate) {
            $decoded = json_decode($candidate, true);
            if (is_array($decoded) && ! array_is_list($decoded)) {
                return $decoded;
            }
        }

        return null;
    }
}
