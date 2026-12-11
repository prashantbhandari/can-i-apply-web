<?php

namespace App\Services\CoverLetter\Docx;

use App\Services\CoverLetter\CoverLetterParagraphs;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;

/**
 * Renders cover-letter text as a plain .docx: one A4 section, one paragraph
 * per blank-line-separated block. Single lines inside a paragraph (such as
 * the "Sincerely," / name sign-off) are kept as line breaks.
 */
class CoverLetterDocxBuilder
{
    private const MARGIN_TWIPS = 1440;

    private const PARAGRAPH_STYLE = 'LetterParagraph';

    public function build(string $content, string $displayTitle): string
    {
        // Without this, "&", "<" or ">" in the letter produces invalid XML
        // that Word reports as a corrupt document.
        Settings::setOutputEscapingEnabled(true);

        $phpWord = new PhpWord;
        $phpWord->getDocInfo()->setTitle($displayTitle);
        $phpWord->setDefaultFontName('Calibri');
        $phpWord->setDefaultFontSize(11);
        $phpWord->addParagraphStyle(self::PARAGRAPH_STYLE, ['spaceAfter' => 200, 'spaceBefore' => 0]);

        $section = $phpWord->addSection([
            'paperSize' => 'A4',
            'marginLeft' => self::MARGIN_TWIPS,
            'marginRight' => self::MARGIN_TWIPS,
            'marginTop' => self::MARGIN_TWIPS,
            'marginBottom' => self::MARGIN_TWIPS,
        ]);

        foreach (CoverLetterParagraphs::split($content) as $paragraph) {
            $textRun = $section->addTextRun(self::PARAGRAPH_STYLE);
            $lines = preg_split('/\R/', $paragraph) ?: [$paragraph];

            foreach ($lines as $index => $line) {
                if ($index > 0) {
                    $textRun->addTextBreak();
                }
                $textRun->addText(trim($line));
            }
        }

        ob_start();
        IOFactory::createWriter($phpWord, 'Word2007')->save('php://output');

        return (string) ob_get_clean();
    }
}
