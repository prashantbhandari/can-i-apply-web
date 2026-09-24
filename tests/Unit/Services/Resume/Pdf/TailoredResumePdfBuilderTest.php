<?php

namespace Tests\Unit\Services\Resume\Pdf;

use App\Services\Resume\Pdf\TailoredResumePdfBuilder;
use App\Services\Resume\TailoredResumeSections;
use Smalot\PdfParser\Parser as PdfParser;
use Tests\TestCase;

class TailoredResumePdfBuilderTest extends TestCase
{
    public function test_produces_a_valid_pdf_containing_the_resume_text_as_selectable_text(): void
    {
        $sections = TailoredResumeSections::normalize([
            'contact' => ['name' => 'Jane Doe'],
            'summary' => 'UNIQUE-SUMMARY-MARKER',
            'experience' => [['title' => 'Backend Engineer', 'company' => 'Acme Co', 'bullets' => ['UNIQUE-BULLET-MARKER']]],
            'sectionOrder' => ['summary', 'experience'],
        ]);

        $bytes = (new TailoredResumePdfBuilder)->build($sections, 'Jane Doe Resume');

        $this->assertStringStartsWith('%PDF-', $bytes);

        $text = (new PdfParser)->parseContent($bytes)->getText();

        $this->assertStringContainsString('Jane Doe', $text);
        $this->assertStringContainsString('UNIQUE-SUMMARY-MARKER', $text);
        $this->assertStringContainsString('Backend Engineer', $text);
        $this->assertStringContainsString('UNIQUE-BULLET-MARKER', $text);
    }
}
