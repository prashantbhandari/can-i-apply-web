<?php

namespace Tests\Unit\Services\Resume;

use App\Services\Resume\TailoredResumeSections;
use PHPUnit\Framework\TestCase;

class TailoredResumeSectionsTest extends TestCase
{
    public function test_keeps_a_well_formed_reply(): void
    {
        $reply = [
            'contact' => ['name' => 'Jane Doe', 'title' => 'Engineer', 'email' => 'jane@example.com', 'phone' => null, 'location' => 'Remote', 'links' => ['github.com/jane']],
            'summary' => 'A summary.',
            'experience' => [['title' => 'Engineer', 'company' => 'Acme', 'location' => null, 'startDate' => '2020', 'endDate' => 'Present', 'bullets' => ['Did things.']]],
            'education' => [['degree' => 'BSc', 'institution' => 'State U', 'location' => null, 'startDate' => null, 'endDate' => '2019', 'details' => []]],
            'skills' => [['category' => 'Languages', 'items' => ['PHP', 'JS']]],
            'otherSections' => [['heading' => 'Projects', 'items' => ['Built a thing.']]],
            'sectionOrder' => ['summary', 'experience', 'education', 'skills', 'Projects'],
        ];

        $this->assertSame($reply, TailoredResumeSections::normalize($reply));
    }

    public function test_an_empty_reply_gets_a_default_ordering_of_no_sections(): void
    {
        $result = TailoredResumeSections::normalize([]);

        $this->assertNull($result['contact']['name']);
        $this->assertSame([], $result['experience']);
        $this->assertSame([], $result['sectionOrder']);
    }

    public function test_default_order_only_includes_sections_that_have_content(): void
    {
        $result = TailoredResumeSections::normalize([
            'summary' => 'A summary.',
            'skills' => [['category' => null, 'items' => ['PHP']]],
            'otherSections' => [['heading' => 'Projects', 'items' => ['A project.']]],
        ]);

        $this->assertSame(['summary', 'skills', 'Projects'], $result['sectionOrder']);
    }

    public function test_experience_rows_missing_both_title_and_company_are_dropped(): void
    {
        $result = TailoredResumeSections::normalize([
            'experience' => [
                ['title' => 'Engineer', 'company' => '', 'bullets' => []],
                ['title' => '', 'company' => '', 'bullets' => []],
            ],
        ]);

        $this->assertCount(1, $result['experience']);
        $this->assertSame('Engineer', $result['experience'][0]['title']);
    }

    public function test_education_rows_missing_both_degree_and_institution_are_dropped(): void
    {
        $result = TailoredResumeSections::normalize([
            'education' => [
                ['degree' => '', 'institution' => ''],
                ['degree' => 'BSc', 'institution' => ''],
            ],
        ]);

        $this->assertCount(1, $result['education']);
    }

    public function test_skill_groups_with_no_items_are_dropped(): void
    {
        $result = TailoredResumeSections::normalize([
            'skills' => [['category' => 'Empty', 'items' => []], ['category' => null, 'items' => ['PHP']]],
        ]);

        $this->assertCount(1, $result['skills']);
        $this->assertSame(['PHP'], $result['skills'][0]['items']);
    }

    public function test_other_sections_missing_a_heading_or_items_are_dropped(): void
    {
        $result = TailoredResumeSections::normalize([
            'otherSections' => [
                ['heading' => '', 'items' => ['x']],
                ['heading' => 'Projects', 'items' => []],
                ['heading' => 'Awards', 'items' => ['Employee of the month']],
            ],
        ]);

        $this->assertCount(1, $result['otherSections']);
        $this->assertSame('Awards', $result['otherSections'][0]['heading']);
    }

    public function test_malformed_lists_are_dropped_rather_than_crashing(): void
    {
        $result = TailoredResumeSections::normalize([
            'experience' => 'none',
            'contact' => 'nope',
            'sectionOrder' => 'nope',
        ]);

        $this->assertSame([], $result['experience']);
        $this->assertNull($result['contact']['name']);
        $this->assertSame([], $result['sectionOrder']);
    }

    public function test_an_invalid_section_order_falls_back_to_the_default(): void
    {
        $result = TailoredResumeSections::normalize([
            'summary' => 'A summary.',
            'sectionOrder' => 'not-a-list',
        ]);

        $this->assertSame(['summary'], $result['sectionOrder']);
    }
}
