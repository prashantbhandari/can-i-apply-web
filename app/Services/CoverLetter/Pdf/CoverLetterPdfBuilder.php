<?php

namespace App\Services\CoverLetter\Pdf;

use App\Services\CoverLetter\CoverLetterParagraphs;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Renders cover-letter text as a PDF via resources/views/pdf/cover-letter.blade.php,
 * with real selectable text.
 */
class CoverLetterPdfBuilder
{
    public function build(string $content, string $displayTitle): string
    {
        return Pdf::loadView('pdf.cover-letter', [
            'paragraphs' => CoverLetterParagraphs::split($content),
            'displayTitle' => $displayTitle,
        ])
            ->setPaper('a4')
            ->output();
    }
}
