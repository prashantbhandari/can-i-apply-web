<?php

namespace App\Services\JobAnalysis;

/**
 * Normalises the model's JSON into a shape the views can rely on.
 *
 * The response schema is enforced only by the prompt, so every field is
 * coerced: unknown enum values fall back to a safe default and missing lists
 * become empty.
 */
final class AnalysisResult
{
    public const VERDICTS = ['apply', 'caution', 'skip'];

    /**
     * @param  array<string, mixed>  $raw
     * @return array{
     *     verdict: string,
     *     headline: string,
     *     role: string|null,
     *     company: string|null,
     *     posting_status: string,
     *     dealbreakers: list<array{issue: string, category: string, severity: string, evidence: string, confidence: string}>,
     *     timezone_note: string|null,
     *     notes: list<string>,
     *     matches: list<array{point: string, evidence: string}>,
     *     gaps: list<array{point: string, severity: string}>
     * }
     */
    public static function normalize(array $raw): array
    {
        return [
            'verdict' => self::oneOf($raw['verdict'] ?? null, self::VERDICTS, 'caution'),
            'headline' => self::text($raw['headline'] ?? ''),
            'role' => self::text($raw['role'] ?? '') ?: null,
            'company' => self::text($raw['company'] ?? '') ?: null,
            'posting_status' => self::oneOf($raw['posting_status'] ?? null, ['active', 'evergreen', 'unclear'], 'unclear'),
            'dealbreakers' => self::rows($raw['dealbreakers'] ?? [], fn (array $row): array => [
                'issue' => self::text($row['issue'] ?? ''),
                'category' => self::text($row['category'] ?? '') ?: 'other',
                'severity' => self::oneOf($row['severity'] ?? null, ['absolute', 'soft'], 'soft'),
                'evidence' => self::text($row['evidence'] ?? ''),
                'confidence' => self::oneOf($row['confidence'] ?? null, ['certain', 'likely'], 'likely'),
            ]),
            'timezone_note' => self::text($raw['timezone_note'] ?? '') ?: null,
            'notes' => array_values(array_filter(array_map(
                self::text(...),
                is_array($raw['notes'] ?? null) ? $raw['notes'] : [],
            ))),
            'matches' => self::rows($raw['matches'] ?? [], fn (array $row): array => [
                'point' => self::text($row['point'] ?? ''),
                'evidence' => self::text($row['evidence'] ?? ''),
            ]),
            'gaps' => self::rows($raw['gaps'] ?? [], fn (array $row): array => [
                'point' => self::text($row['point'] ?? ''),
                'severity' => self::oneOf($row['severity'] ?? null, ['hard', 'bonus'], 'bonus'),
            ]),
        ];
    }

    /**
     * @param  callable(array<string, mixed>): array<string, string>  $shape
     * @return list<array<string, string>>
     */
    private static function rows(mixed $rows, callable $shape): array
    {
        if (! is_array($rows)) {
            return [];
        }

        return array_values(array_map($shape, array_filter($rows, 'is_array')));
    }

    /**
     * @param  list<string>  $allowed
     */
    private static function oneOf(mixed $value, array $allowed, string $default): string
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : $default;
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
