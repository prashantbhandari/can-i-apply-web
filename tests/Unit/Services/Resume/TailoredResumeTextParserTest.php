<?php

namespace Tests\Unit\Services\Resume;

use App\Services\Resume\TailoredResumeSections;
use App\Services\Resume\TailoredResumeTextParser;
use App\Services\Resume\TailoredResumeTextRenderer;
use PHPUnit\Framework\TestCase;

class TailoredResumeTextParserTest extends TestCase
{
    public function test_round_trips_a_full_resume_through_render_and_parse(): void
    {
        $sections = TailoredResumeSections::normalize([
            'contact' => ['name' => 'Jane Doe', 'title' => 'Senior Engineer', 'email' => 'jane@example.com', 'phone' => '555-1234', 'location' => 'Remote', 'links' => ['github.com/jane']],
            'summary' => 'A tailored summary.',
            'experience' => [
                ['title' => 'Backend Engineer', 'company' => 'Acme', 'startDate' => '2019', 'endDate' => '2024', 'bullets' => ['Built APIs.', 'Led migrations.']],
                ['title' => 'Junior Engineer', 'company' => 'Beta Co', 'startDate' => '2016', 'endDate' => '2019', 'bullets' => ['Wrote tests.']],
            ],
            'education' => [['degree' => 'BSc Computer Science', 'institution' => 'State U', 'endDate' => '2016', 'details' => ['Graduated with honours.']]],
            'skills' => [
                ['category' => 'Languages', 'items' => ['PHP', 'JS']],
                ['category' => null, 'items' => ['Communication']],
            ],
            'otherSections' => [['heading' => 'PROJECTS', 'items' => ['Built a widget.']]],
            'sectionOrder' => ['summary', 'experience', 'education', 'skills', 'PROJECTS'],
        ]);

        $text = TailoredResumeTextRenderer::render($sections);
        $parsed = TailoredResumeTextParser::parse($text);

        $this->assertSame($sections, $parsed);
    }

    public function test_a_custom_headings_original_casing_is_not_preserved_across_a_round_trip(): void
    {
        // Documented, accepted lossiness: the renderer always upper-cases a
        // custom section heading, so a round trip through edited text can't
        // recover its original casing.
        $sections = TailoredResumeSections::normalize([
            'otherSections' => [['heading' => 'Projects', 'items' => ['Built a widget.']]],
            'sectionOrder' => ['Projects'],
        ]);

        $parsed = TailoredResumeTextParser::parse(TailoredResumeTextRenderer::render($sections));

        $this->assertSame('PROJECTS', $parsed['otherSections'][0]['heading']);
    }

    public function test_reproduces_a_custom_section_order(): void
    {
        $sections = TailoredResumeSections::normalize([
            'summary' => 'A summary.',
            'skills' => [['category' => null, 'items' => ['PHP']]],
            'experience' => [['title' => 'Engineer', 'company' => 'Acme', 'bullets' => []]],
            'sectionOrder' => ['skills', 'summary', 'experience'],
        ]);

        $text = TailoredResumeTextRenderer::render($sections);
        $parsed = TailoredResumeTextParser::parse($text);

        $this->assertSame(['skills', 'summary', 'experience'], $parsed['sectionOrder']);
    }

    public function test_splits_multiple_experience_entries_and_strips_bullet_prefixes(): void
    {
        $text = <<<'TEXT'
            Jane Doe

            EXPERIENCE
            Backend Engineer — Acme (2019 – 2024)
            - Built APIs.
            - Led migrations.

            Junior Engineer — Beta Co (2016 – 2019)
            - Wrote tests.
            TEXT;

        $parsed = TailoredResumeTextParser::parse($text);

        $this->assertSame([
            ['heading' => 'Backend Engineer — Acme (2019 – 2024)', 'bullets' => ['Built APIs.', 'Led migrations.']],
            ['heading' => 'Junior Engineer — Beta Co (2016 – 2019)', 'bullets' => ['Wrote tests.']],
        ], $parsed['experience']);
    }

    public function test_parses_a_skills_line_with_a_category_label(): void
    {
        $parsed = TailoredResumeTextParser::parse("SKILLS\nLanguages: PHP, JS");

        $this->assertSame([['category' => 'Languages', 'items' => ['PHP', 'JS']]], $parsed['skills']);
    }

    public function test_parses_a_plain_skills_line_without_a_category(): void
    {
        $parsed = TailoredResumeTextParser::parse("SKILLS\nPHP, JS");

        $this->assertSame([['category' => null, 'items' => ['PHP', 'JS']]], $parsed['skills']);
    }

    public function test_parses_a_custom_heading_into_other_sections(): void
    {
        $parsed = TailoredResumeTextParser::parse("PROJECTS\n- Built a widget.");

        $this->assertSame([['heading' => 'PROJECTS', 'items' => ['Built a widget.']]], $parsed['otherSections']);
        $this->assertSame(['PROJECTS'], $parsed['sectionOrder']);
    }

    public function test_tolerates_a_missing_blank_line_between_experience_entries(): void
    {
        $text = <<<'TEXT'
            EXPERIENCE
            Backend Engineer — Acme (2019 – 2024)
            - Built APIs.
            Junior Engineer — Beta Co (2016 – 2019)
            - Wrote tests.
            TEXT;

        $parsed = TailoredResumeTextParser::parse($text);

        $this->assertCount(2, $parsed['experience']);
        $this->assertSame('Junior Engineer — Beta Co (2016 – 2019)', $parsed['experience'][1]['heading']);
    }

    public function test_captures_a_stray_line_without_a_bullet_prefix_instead_of_dropping_it(): void
    {
        $parsed = TailoredResumeTextParser::parse("PROJECTS\nBuilt a widget without a dash.");

        $this->assertSame(['Built a widget without a dash.'], $parsed['otherSections'][0]['items']);
    }

    public function test_returns_null_for_an_empty_string(): void
    {
        $this->assertNull(TailoredResumeTextParser::parse(''));
    }

    public function test_returns_null_when_nothing_recognizable_is_found(): void
    {
        $this->assertNull(TailoredResumeTextParser::parse("\n\n   \n"));
    }
}
