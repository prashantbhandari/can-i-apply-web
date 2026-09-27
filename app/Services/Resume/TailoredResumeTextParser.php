<?php

namespace App\Services\Resume;

use Illuminate\Support\Str;

/**
 * Parses text in the exact shape TailoredResumeTextRenderer::render()
 * produces back into the normalised sections array (see
 * TailoredResumeSections::normalize()), so a user's manual edit to the
 * plain-text preview can be turned back into structured data for the
 * Word/PDF exports.
 *
 * Never throws: unrecognisable input degrades gracefully to null, and stray
 * lines inside a recognised block are captured rather than dropped. Some
 * lossiness is accepted as the cost of a plain-text round trip:
 * - a custom section's heading keeps whatever case the user saved it in
 *   (the renderer emits it upper-cased, so a resave typically stays upper-case)
 * - an entry heading written entirely in capitals could be mistaken for a
 *   new section marker (mitigated for short lines — see isMarkerLine())
 * - a skills/other-section line containing a literal ": " that isn't meant
 *   as a category label will be parsed as one
 */
final class TailoredResumeTextParser
{
    /**
     * @return array{
     *     contact: array{name: ?string, title: ?string, contactLine: ?string},
     *     summary: ?string,
     *     experience: list<array{heading: string, bullets: list<string>}>,
     *     education: list<array{heading: string, details: list<string>}>,
     *     skills: list<array{category: ?string, items: list<string>}>,
     *     otherSections: list<array{heading: string, items: list<string>}>,
     *     sectionOrder: list<string>
     * }|null
     */
    public static function parse(string $text): ?array
    {
        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
        $count = count($lines);
        $index = 0;

        $contactLines = [];
        while ($index < $count && trim($lines[$index]) !== '' && ! self::isMarkerLine(trim($lines[$index]))) {
            $contactLines[] = trim($lines[$index]);
            $index++;
        }
        while ($index < $count && trim($lines[$index]) === '') {
            $index++;
        }

        $contact = [
            'name' => $contactLines[0] ?? null,
            'title' => $contactLines[1] ?? null,
            'contactLine' => count($contactLines) > 2 ? implode(' · ', array_slice($contactLines, 2)) : null,
        ];

        $sectionOrder = [];
        $summary = null;
        $experience = [];
        $education = [];
        $skills = [];
        $otherSections = [];

        while ($index < $count) {
            $line = trim($lines[$index]);

            if ($line === '' || ! self::isMarkerLine($line)) {
                $index++;

                continue;
            }

            $marker = Str::upper($line);
            $index++;

            match ($marker) {
                'SUMMARY' => [$summary, $index] = self::parseSummaryBlock($lines, $index, $count),
                'EXPERIENCE' => [$experience, $index] = self::parseEntries($lines, $index, $count, 'bullets'),
                'EDUCATION' => [$education, $index] = self::parseEntries($lines, $index, $count, 'details'),
                'SKILLS' => [$skills, $index] = self::parseSkillsBlock($lines, $index, $count),
                default => [$otherSections, $sectionOrder, $index] = self::parseOtherSection($lines, $index, $count, $line, $otherSections, $sectionOrder),
            };

            if ($marker === 'SUMMARY' && $summary !== null) {
                $sectionOrder[] = 'summary';
            } elseif ($marker === 'EXPERIENCE' && $experience !== []) {
                $sectionOrder[] = 'experience';
            } elseif ($marker === 'EDUCATION' && $education !== []) {
                $sectionOrder[] = 'education';
            } elseif ($marker === 'SKILLS' && $skills !== []) {
                $sectionOrder[] = 'skills';
            }
        }

        if ($contact['name'] === null && $contact['title'] === null && $contact['contactLine'] === null && $sectionOrder === []) {
            return null;
        }

        return [
            'contact' => $contact,
            'summary' => $summary,
            'experience' => $experience,
            'education' => $education,
            'skills' => $skills,
            'otherSections' => $otherSections,
            'sectionOrder' => $sectionOrder,
        ];
    }

    private static function isMarkerLine(string $trimmedLine): bool
    {
        if ($trimmedLine === '' || str_starts_with($trimmedLine, '- ')) {
            return false;
        }

        // Section markers are short bare words/phrases (SUMMARY, EXPERIENCE,
        // a custom heading like PROJECTS). Excluding punctuation and short
        // lines keeps a comma-joined or single all-caps skill acronym (e.g.
        // "PHP, JS" or a lone "PHP") from being mistaken for one — a real
        // resume section heading is essentially never that short or that
        // punctuated.
        if (mb_strlen($trimmedLine) < 5 || preg_match('/[,:;]/', $trimmedLine) === 1) {
            return false;
        }

        if (! preg_match('/\p{L}/u', $trimmedLine)) {
            return false;
        }

        return Str::upper($trimmedLine) === $trimmedLine;
    }

    /**
     * @param  list<string>  $lines
     * @return array{0: ?string, 1: int}
     */
    private static function parseSummaryBlock(array $lines, int $index, int $count): array
    {
        $buffer = [];
        while ($index < $count && trim($lines[$index]) !== '' && ! self::isMarkerLine(trim($lines[$index]))) {
            $buffer[] = trim($lines[$index]);
            $index++;
        }

        return [$buffer === [] ? null : implode("\n", $buffer), $index];
    }

    /**
     * @param  list<string>  $lines
     * @return array{0: list<array<string, mixed>>, 1: int}
     */
    private static function parseEntries(array $lines, int $index, int $count, string $itemsKey): array
    {
        $entries = [];

        while (true) {
            while ($index < $count && trim($lines[$index]) === '') {
                $index++;
            }

            if ($index >= $count) {
                break;
            }

            $line = trim($lines[$index]);
            if (self::isMarkerLine($line)) {
                break;
            }

            $heading = $line;
            $index++;

            $items = [];
            while ($index < $count && trim($lines[$index]) !== '' && str_starts_with(trim($lines[$index]), '- ')) {
                $items[] = trim(substr(trim($lines[$index]), 2));
                $index++;
            }

            if ($heading !== '') {
                $entries[] = ['heading' => $heading, $itemsKey => $items];
            }
        }

        return [$entries, $index];
    }

    /**
     * @param  list<string>  $lines
     * @return array{0: list<array{category: ?string, items: list<string>}>, 1: int}
     */
    private static function parseSkillsBlock(array $lines, int $index, int $count): array
    {
        $groups = [];

        while ($index < $count && trim($lines[$index]) !== '' && ! self::isMarkerLine(trim($lines[$index]))) {
            $line = trim($lines[$index]);
            $index++;

            if (preg_match('/^([^:]+):\s*(.+)$/', $line, $matches) === 1) {
                $category = trim($matches[1]);
                $rest = $matches[2];
            } else {
                $category = null;
                $rest = $line;
            }

            $items = array_values(array_filter(array_map('trim', explode(',', $rest)), fn (string $item): bool => $item !== ''));

            if ($items !== []) {
                $groups[] = ['category' => $category, 'items' => $items];
            }
        }

        return [$groups, $index];
    }

    /**
     * @param  list<string>  $lines
     * @param  list<array{heading: string, items: list<string>}>  $otherSections
     * @param  list<string>  $sectionOrder
     * @return array{0: list<array{heading: string, items: list<string>}>, 1: list<string>, 2: int}
     */
    private static function parseOtherSection(array $lines, int $index, int $count, string $heading, array $otherSections, array $sectionOrder): array
    {
        $items = [];
        while ($index < $count && trim($lines[$index]) !== '' && ! self::isMarkerLine(trim($lines[$index]))) {
            $line = trim($lines[$index]);
            $index++;
            $items[] = str_starts_with($line, '- ') ? trim(substr($line, 2)) : $line;
        }

        if ($items !== []) {
            $otherSections[] = ['heading' => $heading, 'items' => $items];
            $sectionOrder[] = $heading;
        }

        return [$otherSections, $sectionOrder, $index];
    }
}
