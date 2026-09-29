<?php

namespace App\Services\AtsScore;

/**
 * Normalises the model's JSON into a shape the views can rely on.
 *
 * The response schema is enforced only by the prompt, so every field is
 * coerced: unknown enum values fall back to a safe default, missing lists
 * become empty, and a missing/non-numeric score becomes 0.
 */
final class AtsScoreResult
{
    public const IMPORTANCE = ['required', 'preferred'];

    public const SECTION_STATUSES = ['present', 'weak', 'missing'];

    public const SEVERITIES = ['high', 'medium', 'low'];

    /**
     * @param  array<string, mixed>  $raw
     * @return array{
     *     score: int,
     *     summary: string,
     *     matched_keywords: list<array{keyword: string, evidence: string}>,
     *     missing_keywords: list<array{keyword: string, importance: string}>,
     *     section_checks: list<array{section: string, status: string, note: string}>,
     *     formatting_issues: list<array{issue: string, severity: string}>,
     *     suggestions: list<string>
     * }
     */
    public static function normalize(array $raw): array
    {
        return [
            'score' => self::score($raw['score'] ?? null),
            'summary' => self::text($raw['summary'] ?? ''),
            'matched_keywords' => self::rows($raw['matched_keywords'] ?? [], fn (array $row): array => [
                'keyword' => self::text($row['keyword'] ?? ''),
                'evidence' => self::text($row['evidence'] ?? ''),
            ]),
            'missing_keywords' => self::rows($raw['missing_keywords'] ?? [], fn (array $row): array => [
                'keyword' => self::text($row['keyword'] ?? ''),
                'importance' => self::oneOf($row['importance'] ?? null, self::IMPORTANCE, 'preferred'),
            ]),
            'section_checks' => self::rows($raw['section_checks'] ?? [], fn (array $row): array => [
                'section' => self::text($row['section'] ?? ''),
                'status' => self::oneOf($row['status'] ?? null, self::SECTION_STATUSES, 'present'),
                'note' => self::text($row['note'] ?? ''),
            ]),
            'formatting_issues' => self::rows($raw['formatting_issues'] ?? [], fn (array $row): array => [
                'issue' => self::text($row['issue'] ?? ''),
                'severity' => self::oneOf($row['severity'] ?? null, self::SEVERITIES, 'medium'),
            ]),
            'suggestions' => array_values(array_filter(array_map(
                self::text(...),
                is_array($raw['suggestions'] ?? null) ? $raw['suggestions'] : [],
            ))),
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

    private static function score(mixed $value): int
    {
        if (! is_numeric($value)) {
            return 0;
        }

        return max(0, min(100, (int) round((float) $value)));
    }
}
