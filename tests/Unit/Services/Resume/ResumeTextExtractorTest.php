<?php

namespace Tests\Unit\Services\Resume;

use App\Services\Resume\ResumeTextExtractor;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\TestCase;

class ResumeTextExtractorTest extends TestCase
{
    public function test_extracts_text_from_a_plain_text_file(): void
    {
        $file = UploadedFile::fake()->createWithContent('resume.txt', 'Senior PHP Developer with 6 years of experience.');

        $this->assertSame(
            'Senior PHP Developer with 6 years of experience.',
            (new ResumeTextExtractor)->extract($file),
        );
    }

    public function test_returns_empty_text_instead_of_throwing_for_a_pdf_that_cannot_be_parsed(): void
    {
        $file = UploadedFile::fake()->createWithContent('resume.pdf', 'not actually a pdf');

        $this->assertSame('', (new ResumeTextExtractor)->extract($file));
    }
}
