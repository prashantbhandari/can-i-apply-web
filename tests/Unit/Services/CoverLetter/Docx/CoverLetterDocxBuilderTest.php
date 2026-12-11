<?php

namespace Tests\Unit\Services\CoverLetter\Docx;

use App\Services\CoverLetter\Docx\CoverLetterDocxBuilder;
use Tests\TestCase;
use ZipArchive;

class CoverLetterDocxBuilderTest extends TestCase
{
    public function test_produces_a_docx_with_escaped_letter_text(): void
    {
        $bytes = (new CoverLetterDocxBuilder)->build("Dear Hiring Manager,\n\nR&D <lead> UNIQUE-BODY-MARKER\n\nSincerely,\nJane Doe", 'Cover letter');

        $this->assertStringStartsWith("PK\x03\x04", $bytes);

        $path = tempnam(sys_get_temp_dir(), 'docx');
        file_put_contents($path, $bytes);
        $zip = new ZipArchive;
        $zip->open($path);
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        unlink($path);

        $this->assertStringContainsString('R&amp;D &lt;lead&gt; UNIQUE-BODY-MARKER', $xml);
        $this->assertStringContainsString('Jane Doe', $xml);
        $this->assertNotFalse(simplexml_load_string($xml), 'document.xml must be valid XML');
    }
}
