<?php

namespace App\Services\Resume;

/**
 * Normalises the tailoring model's JSON into a shape the text/Word/PDF
 * renderers can rely on.
 *
 * The response schema is enforced only by the prompt, so every field is
 * coerced: rows missing their identifying fields are dropped, and a missing
 * or invalid sectionOrder falls back to a sensible default built from
 * whichever sections actually have content.
 */
final class TailoredResumeSections
{
    public const CORE_SECTIONS = ['summary', 'experience', 'education', 'skills'];

    /**
     * @param  array<string, mixed>  $raw
     * @return array{
     *     contact: array{name: ?string, title: ?string, email: ?string, phone: ?string, location: ?string, links: list<string>},
     *     summary: ?string,
     *     experience: list<array{title: string, company: string, location: ?string, startDate: ?string, endDate: ?string, bullets: list<string>}>,
     *     education: list<array{degree: string, institution: string, location: ?string, startDate: ?string, endDate: ?string, details: list<string>}>,
     *     skills: list<array{category: ?string, items: list<string>}>,
     *     otherSections: list<array{heading: string, items: list<string>}>,
     *     sectionOrder: list<string>
     * }
     */
    public static function normalize(array $raw): array
    {
        $contact = is_array($raw['contact'] ?? null) ? $raw['contact'] : [];

        $normalized = [
            'contact' => [
                'name' => self::nullableText($contact['name'] ?? null),
                'title' => self::nullableText($contact['title'] ?? null),
                'email' => self::nullableText($contact['email'] ?? null),
                'phone' => self::nullableText($contact['phone'] ?? null),
                'location' => self::nullableText($contact['location'] ?? null),
                'links' => self::stringList($contact['links'] ?? []),
            ],
            'summary' => self::nullableText($raw['summary'] ?? null),
            'experience' => self::rows($raw['experience'] ?? [], function (array $row): ?array {
                $title = self::text($row['title'] ?? '');
                $company = self::text($row['company'] ?? '');
                if ($title === '' && $company === '') {
                    return null;
                }

                return [
                    'title' => $title,
                    'company' => $company,
                    'location' => self::nullableText($row['location'] ?? null),
                    'startDate' => self::nullableText($row['startDate'] ?? null),
                    'endDate' => self::nullableText($row['endDate'] ?? null),
                    'bullets' => self::stringList($row['bullets'] ?? []),
                ];
            }),
            'education' => self::rows($raw['education'] ?? [], function (array $row): ?array {
                $degree = self::text($row['degree'] ?? '');
                $institution = self::text($row['institution'] ?? '');
                if ($degree === '' && $institution === '') {
                    return null;
                }

                return [
                    'degree' => $degree,
                    'institution' => $institution,
                    'location' => self::nullableText($row['location'] ?? null),
                    'startDate' => self::nullableText($row['startDate'] ?? null),
                    'endDate' => self::nullableText($row['endDate'] ?? null),
                    'details' => self::stringList($row['details'] ?? []),
                ];
            }),
            'skills' => self::rows($raw['skills'] ?? [], function (array $row): ?array {
                $items = self::stringList($row['items'] ?? []);
                if ($items === []) {
                    return null;
                }

                return [
                    'category' => self::nullableText($row['category'] ?? null),
                    'items' => $items,
                ];
            }),
            'otherSections' => self::rows($raw['otherSections'] ?? [], function (array $row): ?array {
                $heading = self::text($row['heading'] ?? '');
                $items = self::stringList($row['items'] ?? []);
                if ($heading === '' || $items === []) {
                    return null;
                }

                return ['heading' => $heading, 'items' => $items];
            }),
        ];

        $normalized['sectionOrder'] = self::sectionOrder($raw['sectionOrder'] ?? null, $normalized);

        return $normalized;
    }

    /**
     * @param  array{summary: ?string, experience: list<mixed>, education: list<mixed>, skills: list<mixed>, otherSections: list<array{heading: string, items: list<string>}>}  $normalized
     * @return list<string>
     */
    private static function sectionOrder(mixed $order, array $normalized): array
    {
        $given = self::stringList($order);
        if ($given !== []) {
            return $given;
        }

        $default = array_values(array_filter(self::CORE_SECTIONS, fn (string $section): bool => match ($section) {
            'summary' => $normalized['summary'] !== null,
            default => $normalized[$section] !== [],
        }));

        return [...$default, ...array_map(fn (array $section): string => $section['heading'], $normalized['otherSections'])];
    }

    /**
     * @param  callable(array<string, mixed>): (array<string, mixed>|null)  $shape
     * @return list<array<string, mixed>>
     */
    private static function rows(mixed $rows, callable $shape): array
    {
        if (! is_array($rows)) {
            return [];
        }

        return array_values(array_filter(array_map($shape, array_filter($rows, 'is_array'))));
    }

    /**
     * @return list<string>
     */
    private static function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter(array_map(self::text(...), $value), fn (string $item): bool => $item !== ''));
    }

    private static function nullableText(mixed $value): ?string
    {
        $text = self::text($value);

        return $text === '' ? null : $text;
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
