<?php

namespace Tests\Unit\Services\Resume;

use App\Services\Resume\TailoredResumeSections;
use App\Services\Resume\TailoredResumeTextRenderer;
use PHPUnit\Framework\TestCase;

class TailoredResumeTextRendererTest extends TestCase
{
    public function test_renders_contact_summary_experience_education_and_skills_in_order(): void
    {
        $sections = TailoredResumeSections::normalize([
            'contact' => ['name' => 'Jane Doe', 'title' => 'Engineer', 'location' => 'Remote'],
            'summary' => 'A tailored summary.',
            'experience' => [['title' => 'Backend Engineer', 'company' => 'Acme', 'startDate' => '2019', 'endDate' => '2024', 'bullets' => ['Built APIs.']]],
            'education' => [['degree' => 'BSc Computer Science', 'institution' => 'State U', 'endDate' => '2018']],
            'skills' => [['category' => null, 'items' => ['PHP', 'Laravel']]],
            'sectionOrder' => ['summary', 'experience', 'education', 'skills'],
        ]);

        $text = TailoredResumeTextRenderer::render($sections);

        $this->assertStringContainsString('Jane Doe', $text);
        $this->assertStringContainsString('Engineer', $text);
        $this->assertStringContainsString('Remote', $text);

        $summaryPos = strpos($text, 'SUMMARY');
        $experiencePos = strpos($text, 'EXPERIENCE');
        $educationPos = strpos($text, 'EDUCATION');
        $skillsPos = strpos($text, 'SKILLS');

        $this->assertNotFalse($summaryPos);
        $this->assertLessThan($experiencePos, $summaryPos);
        $this->assertLessThan($educationPos, $experiencePos);
        $this->assertLessThan($skillsPos, $educationPos);

        $this->assertStringContainsString('A tailored summary.', $text);
        $this->assertStringContainsString('Backend Engineer — Acme (2019 – 2024)', $text);
        $this->assertStringContainsString('- Built APIs.', $text);
        $this->assertStringContainsString('BSc Computer Science — State U (2018)', $text);
        $this->assertStringContainsString('PHP, Laravel', $text);
    }

    public function test_renders_an_other_section_under_its_own_heading(): void
    {
        $sections = TailoredResumeSections::normalize([
            'otherSections' => [['heading' => 'Projects', 'items' => ['Built a widget.']]],
            'sectionOrder' => ['Projects'],
        ]);

        $text = TailoredResumeTextRenderer::render($sections);

        $this->assertStringContainsString('PROJECTS', $text);
        $this->assertStringContainsString('- Built a widget.', $text);
    }

    public function test_omits_sections_with_no_content(): void
    {
        $sections = TailoredResumeSections::normalize(['contact' => ['name' => 'Jane Doe']]);

        $text = TailoredResumeTextRenderer::render($sections);

        $this->assertSame("Jane Doe\n", $text);
    }

    public function test_grouped_skills_include_their_category_label(): void
    {
        $sections = TailoredResumeSections::normalize([
            'skills' => [['category' => 'Languages', 'items' => ['PHP', 'JS']]],
            'sectionOrder' => ['skills'],
        ]);

        $text = TailoredResumeTextRenderer::render($sections);

        $this->assertStringContainsString('Languages: PHP, JS', $text);
    }
}
