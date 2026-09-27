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

    public function test_escapes_xml_special_characters_in_resume_text(): void
    {
        $sections = TailoredResumeSections::normalize([
            'contact' => ['name' => 'Jane Doe'],
            'summary' => 'Built R&D tools using C++ & the "best" <script> practices',
            'sectionOrder' => ['summary'],
        ]);

        $bytes = (new TailoredResumeDocxBuilder)->build($sections, 'Jane Doe Resume');

        $path = tempnam(sys_get_temp_dir(), 'docx');
        file_put_contents($path, $bytes);

        $zip = new ZipArchive;
        $zip->open($path);
        $documentXml = $zip->getFromName('word/document.xml');
        $zip->close();
        unlink($path);

        $this->assertIsString($documentXml);
        libxml_use_internal_errors(true);
        $isWellFormed = simplexml_load_string($documentXml) !== false;
        $this->assertTrue($isWellFormed, 'document.xml must be well-formed XML when resume text contains &, <, > or " characters.');
        $this->assertStringContainsString('R&amp;D', $documentXml);
    }
}
