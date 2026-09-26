<?php

namespace App\Services\Resume\Docx;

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
    private const MARGIN_TWIPS = 864;

    private const TIGHT_PARAGRAPH_STYLE = 'Tight';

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
        $phpWord->setDefaultFontSize(10);
        $phpWord->addTitleStyle(1, ['bold' => true, 'size' => 15], ['spaceAfter' => 80]);
        $phpWord->addTitleStyle(2, ['bold' => true, 'size' => 11], ['spaceBefore' => 160, 'spaceAfter' => 60]);
        $phpWord->addParagraphStyle(self::TIGHT_PARAGRAPH_STYLE, ['spaceAfter' => 40, 'spaceBefore' => 0]);

        $section = $phpWord->addSection([
            'paperSize' => 'A4',
            'marginLeft' => self::MARGIN_TWIPS,
            'marginRight' => self::MARGIN_TWIPS,
            'marginTop' => self::MARGIN_TWIPS,
            'marginBottom' => self::MARGIN_TWIPS,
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
     * @param  array{name: ?string, title: ?string, contactLine: ?string}  $contact
     */
    private function addContact(Section $section, array $contact): void
    {
        if ($contact['name'] !== null) {
            $section->addTitle($contact['name'], 1);
        }
        if ($contact['title'] !== null) {
            $section->addText($contact['title'], ['italic' => true], self::TIGHT_PARAGRAPH_STYLE);
        }
        if ($contact['contactLine'] !== null) {
            $section->addText($contact['contactLine'], ['size' => 9]);
        }
    }

    private function addSummary(Section $section, ?string $summary): void
    {
        if ($summary === null) {
            return;
        }

        $section->addTitle('Summary', 2);
        $section->addText($summary, [], self::TIGHT_PARAGRAPH_STYLE);
    }

    /**
     * @param  list<array{heading: string, bullets: list<string>}>  $experience
     */
    private function addExperience(Section $section, array $experience): void
    {
        if ($experience === []) {
            return;
        }

        $section->addTitle('Experience', 2);

        foreach ($experience as $role) {
            $section->addText($role['heading'], ['bold' => true], self::TIGHT_PARAGRAPH_STYLE);
            foreach ($role['bullets'] as $bullet) {
                $section->addText("- {$bullet}", [], self::TIGHT_PARAGRAPH_STYLE);
            }
        }
    }

    /**
     * @param  list<array{heading: string, details: list<string>}>  $education
     */
    private function addEducation(Section $section, array $education): void
    {
        if ($education === []) {
            return;
        }

        $section->addTitle('Education', 2);

        foreach ($education as $entry) {
            $section->addText($entry['heading'], ['bold' => true], self::TIGHT_PARAGRAPH_STYLE);
            foreach ($entry['details'] as $detail) {
                $section->addText("- {$detail}", [], self::TIGHT_PARAGRAPH_STYLE);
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
            $section->addText($group['category'] !== null ? "{$group['category']}: {$items}" : $items, [], self::TIGHT_PARAGRAPH_STYLE);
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
                $section->addText("- {$item}", [], self::TIGHT_PARAGRAPH_STYLE);
            }

            return;
        }
    }
}
