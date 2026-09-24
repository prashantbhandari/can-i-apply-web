<?php

namespace Tests\Unit\Services\Resume\Docx;

use App\Services\Resume\Docx\TailoredResumeDocxBuilder;
use App\Services\Resume\TailoredResumeSections;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class TailoredResumeDocxBuilderTest extends TestCase
{
    public function test_produces_a_valid_zip_based_docx_containing_the_resume_text(): void
    {
        $sections = TailoredResumeSections::normalize([
            'contact' => ['name' => 'Jane Doe'],
            'summary' => 'UNIQUE-SUMMARY-MARKER',
            'experience' => [['title' => 'Backend Engineer', 'company' => 'Acme Co', 'bullets' => ['UNIQUE-BULLET-MARKER']]],
            'sectionOrder' => ['summary', 'experience'],
        ]);

        $bytes = (new TailoredResumeDocxBuilder)->build($sections, 'Jane Doe Resume');

        $this->assertStringStartsWith("PK\x03\x04", $bytes);

        $path = tempnam(sys_get_temp_dir(), 'docx');
        file_put_contents($path, $bytes);

        $zip = new ZipArchive;
        $zip->open($path);
        $documentXml = $zip->getFromName('word/document.xml');
        $zip->close();
        unlink($path);

        $this->assertIsString($documentXml);
        $this->assertStringContainsString('Jane Doe', $documentXml);
        $this->assertStringContainsString('UNIQUE-SUMMARY-MARKER', $documentXml);
        $this->assertStringContainsString('Backend Engineer', $documentXml);
        $this->assertStringContainsString('UNIQUE-BULLET-MARKER', $documentXml);
        $this->assertStringNotContainsString('<w:tbl>', $documentXml);
    }
}
