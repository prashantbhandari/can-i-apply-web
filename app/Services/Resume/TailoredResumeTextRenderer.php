<?php

namespace App\Services\Resume;

use Illuminate\Support\Str;

/**
 * Renders normalised tailored-resume sections (see TailoredResumeSections)
 * as plain text, in sectionOrder. This is what backs the .txt download and
 * the on-page preview, so it stays readable without any formatting.
 */
final class TailoredResumeTextRenderer
{
    /**
     * @param  array<string, mixed>  $sections  normalized shape from TailoredResumeSections::normalize()
     */
    public static function render(array $sections): string
    {
        $lines = [];

        $contact = $sections['contact'];
        $contactLine = implode(' · ', array_filter([
            $contact['location'], $contact['email'], $contact['phone'], ...$contact['links'],
        ], fn (?string $value): bool => filled($value)));

        if (filled($contact['name'])) {
            $lines[] = $contact['name'];
        }
        if (filled($contact['title'])) {
            $lines[] = $contact['title'];
        }
        if ($contactLine !== '') {
            $lines[] = $contactLine;
        }
        if ($lines !== []) {
            $lines[] = '';
        }

        foreach ($sections['sectionOrder'] as $section) {
            $block = match ($section) {
                'summary' => self::summary($sections['summary']),
                'experience' => self::experience($sections['experience']),
                'education' => self::education($sections['education']),
                'skills' => self::skills($sections['skills']),
                default => self::otherSection($section, $sections['otherSections']),
            };

            if ($block !== []) {
                $lines = [...$lines, ...$block, ''];
            }
        }

        return rtrim(implode("\n", $lines))."\n";
    }

    /**
     * @return list<string>
     */
    private static function summary(?string $summary): array
    {
        return $summary === null ? [] : ['SUMMARY', $summary];
    }

    /**
     * @param  list<array<string, mixed>>  $experience
     * @return list<string>
     */
    private static function experience(array $experience): array
    {
        if ($experience === []) {
            return [];
        }

        $lines = ['EXPERIENCE'];
        foreach ($experience as $index => $role) {
            if ($index > 0) {
                $lines[] = '';
            }

            $lines[] = TailoredResumeHeading::forRole($role['title'], $role['company'], $role['startDate'], $role['endDate'], $role['location']);
            foreach ($role['bullets'] as $bullet) {
                $lines[] = "- {$bullet}";
            }
        }

        return $lines;
    }

    /**
     * @param  list<array<string, mixed>>  $education
     * @return list<string>
     */
    private static function education(array $education): array
    {
        if ($education === []) {
            return [];
        }

        $lines = ['EDUCATION'];
        foreach ($education as $index => $entry) {
            if ($index > 0) {
                $lines[] = '';
            }

            $lines[] = TailoredResumeHeading::forRole($entry['degree'], $entry['institution'], $entry['startDate'], $entry['endDate'], $entry['location']);
            foreach ($entry['details'] as $detail) {
                $lines[] = "- {$detail}";
            }
        }

        return $lines;
    }

    /**
     * @param  list<array<string, mixed>>  $skills
     * @return list<string>
     */
    private static function skills(array $skills): array
    {
        if ($skills === []) {
            return [];
        }

        $lines = ['SKILLS'];
        foreach ($skills as $group) {
            $items = implode(', ', $group['items']);
            $lines[] = $group['category'] !== null ? "{$group['category']}: {$items}" : $items;
        }

        return $lines;
    }

    /**
     * @param  list<array{heading: string, items: list<string>}>  $otherSections
     * @return list<string>
     */
    private static function otherSection(string $heading, array $otherSections): array
    {
        foreach ($otherSections as $entry) {
            if ($entry['heading'] === $heading) {
                return [Str::upper($heading), ...array_map(fn (string $item): string => "- {$item}", $entry['items'])];
            }
        }

        return [];
    }
}
