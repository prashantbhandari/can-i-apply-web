<?php

namespace App\Services\Resume\Docx;

use App\Services\Resume\TailoredResumeHeading;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;

/**
 * Renders normalised tailored-resume sections (see TailoredResumeSections)
 * as an ATS-friendly .docx: single section, no columns, no tables, text
 * boxes, images, or headers/footers, and real "Heading 1/2" Word styles so
 * ATS parsers that key off style names can find section boundaries.
 *
 * Bullets are plain "- "-prefixed paragraphs rather than native Word list
 * items — some ATS text extractors handle native list XML less reliably
 * than plain text.
 */
class TailoredResumeDocxBuilder
{
    private const TWIPS_PER_INCH = 1440;

    /**
     * @param  array<string, mixed>  $sections  normalized shape from TailoredResumeSections::normalize()
     */
    public function build(array $sections, string $displayTitle): string
    {
        // PhpWord defaults to writing raw, unescaped text; without this, any
        // "&", "<", or ">" in resume content (job titles, skills, etc.)
        // produces invalid XML that Word reports as a corrupt document.
        Settings::setOutputEscapingEnabled(true);

        $phpWord = new PhpWord;
        $phpWord->getDocInfo()->setTitle($displayTitle);
        $phpWord->setDefaultFontName('Calibri');
        $phpWord->setDefaultFontSize(11);
        $phpWord->addTitleStyle(1, ['bold' => true, 'size' => 16], ['spaceAfter' => 120]);
        $phpWord->addTitleStyle(2, ['bold' => true, 'size' => 12], ['spaceBefore' => 240, 'spaceAfter' => 80]);

        $section = $phpWord->addSection([
            'paperSize' => 'A4',
            'marginLeft' => self::TWIPS_PER_INCH,
            'marginRight' => self::TWIPS_PER_INCH,
            'marginTop' => self::TWIPS_PER_INCH,
            'marginBottom' => self::TWIPS_PER_INCH,
        ]);

        $this->addContact($section, $sections['contact']);

        foreach ($sections['sectionOrder'] as $token) {
            match ($token) {
                'summary' => $this->addSummary($section, $sections['summary']),
                'experience' => $this->addExperience($section, $sections['experience']),
                'education' => $this->addEducation($section, $sections['education']),
                'skills' => $this->addSkills($section, $sections['skills']),
                default => $this->addOtherSection($section, $token, $sections['otherSections']),
            };
        }

        ob_start();
        IOFactory::createWriter($phpWord, 'Word2007')->save('php://output');

        return (string) ob_get_clean();
    }

    /**
     * @param  array{name: ?string, title: ?string, email: ?string, phone: ?string, location: ?string, links: list<string>}  $contact
     */
    private function addContact(Section $section, array $contact): void
    {
        if ($contact['name'] !== null) {
            $section->addTitle($contact['name'], 1);
        }
        if ($contact['title'] !== null) {
            $section->addText($contact['title'], ['italic' => true]);
        }

        $line = implode('  ·  ', array_filter([
            $contact['location'], $contact['email'], $contact['phone'], ...$contact['links'],
        ], fn (?string $value): bool => filled($value)));

        if ($line !== '') {
            $section->addText($line, ['size' => 10]);
        }
    }

    private function addSummary(Section $section, ?string $summary): void
    {
        if ($summary === null) {
            return;
        }

        $section->addTitle('Summary', 2);
        $section->addText($summary);
    }

    /**
     * @param  list<array{title: string, company: string, location: ?string, startDate: ?string, endDate: ?string, bullets: list<string>}>  $experience
     */
    private function addExperience(Section $section, array $experience): void
    {
        if ($experience === []) {
            return;
        }

        $section->addTitle('Experience', 2);

        foreach ($experience as $role) {
            $heading = TailoredResumeHeading::forRole($role['title'], $role['company'], $role['startDate'], $role['endDate'], $role['location']);
            $section->addText($heading, ['bold' => true]);
            foreach ($role['bullets'] as $bullet) {
                $section->addText("- {$bullet}");
            }
        }
    }

    /**
     * @param  list<array{degree: string, institution: string, location: ?string, startDate: ?string, endDate: ?string, details: list<string>}>  $education
     */
    private function addEducation(Section $section, array $education): void
    {
        if ($education === []) {
            return;
        }

        $section->addTitle('Education', 2);

        foreach ($education as $entry) {
            $heading = TailoredResumeHeading::forRole($entry['degree'], $entry['institution'], $entry['startDate'], $entry['endDate'], $entry['location']);
            $section->addText($heading, ['bold' => true]);
            foreach ($entry['details'] as $detail) {
                $section->addText("- {$detail}");
            }
        }
    }

    /**
     * @param  list<array{category: ?string, items: list<string>}>  $skills
     */
    private function addSkills(Section $section, array $skills): void
    {
        if ($skills === []) {
            return;
        }

        $section->addTitle('Skills', 2);

        foreach ($skills as $group) {
            $items = implode(', ', $group['items']);
            $section->addText($group['category'] !== null ? "{$group['category']}: {$items}" : $items);
        }
    }

    /**
     * @param  list<array{heading: string, items: list<string>}>  $otherSections
     */
    private function addOtherSection(Section $section, string $heading, array $otherSections): void
    {
        foreach ($otherSections as $entry) {
            if ($entry['heading'] !== $heading) {
                continue;
            }

            $section->addTitle($entry['heading'], 2);
            foreach ($entry['items'] as $item) {
                $section->addText("- {$item}");
            }

            return;
        }
    }
}
