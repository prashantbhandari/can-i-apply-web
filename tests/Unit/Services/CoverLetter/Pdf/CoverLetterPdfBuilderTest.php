<?php

namespace Tests\Unit\Services\CoverLetter\Pdf;

use App\Services\CoverLetter\Pdf\CoverLetterPdfBuilder;
use Smalot\PdfParser\Parser as PdfParser;
use Tests\TestCase;

class CoverLetterPdfBuilderTest extends TestCase
{
    public function test_produces_a_valid_pdf_containing_the_letter_as_selectable_text(): void
    {
        $bytes = (new CoverLetterPdfBuilder)->build("Dear Hiring Manager,\n\nUNIQUE-BODY-MARKER & <b>more</b>\n\nSincerely,\nJane Doe", 'Cover letter');

        $this->assertStringStartsWith('%PDF-', $bytes);

        $text = (new PdfParser)->parseContent($bytes)->getText();

        $this->assertStringContainsString('Dear Hiring Manager', $text);
        $this->assertStringContainsString('UNIQUE-BODY-MARKER & <b>more</b>', $text);
        $this->assertStringContainsString('Jane Doe', $text);
    }
}
