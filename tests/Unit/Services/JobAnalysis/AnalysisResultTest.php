<?php

namespace Tests\Unit\Services\JobAnalysis;

use App\Services\JobAnalysis\AnalysisResult;
use PHPUnit\Framework\TestCase;

class AnalysisResultTest extends TestCase
{
    public function test_keeps_a_well_formed_reply_unchanged(): void
    {
        $reply = [
            'verdict' => 'skip',
            'headline' => 'On-site in Brisbane.',
            'role' => 'Backend Engineer',
            'company' => 'Acme Co',
            'posting_status' => 'evergreen',
            'dealbreakers' => [[
                'issue' => 'Requires Brisbane location',
                'category' => 'location',
                'severity' => 'absolute',
                'evidence' => 'Based on-site in Brisbane',
                'confidence' => 'certain',
            ]],
            'timezone_note' => 'Overlaps 3 hours with AEST.',
            'notes' => ['Occasional travel'],
            'matches' => [['point' => 'PHP', 'evidence' => '5+ years of PHP']],
            'gaps' => [['point' => 'Go', 'severity' => 'hard']],
        ];

        $this->assertSame($reply, AnalysisResult::normalize($reply));
    }

    public function test_an_empty_reply_becomes_a_cautious_empty_result(): void
    {
        $this->assertSame([
            'verdict' => 'caution',
            'headline' => '',
            'role' => null,
            'company' => null,
            'posting_status' => 'unclear',
            'dealbreakers' => [],
            'timezone_note' => null,
            'notes' => [],
            'matches' => [],
            'gaps' => [],
        ], AnalysisResult::normalize([]));
    }

    public function test_unknown_enum_values_fall_back_to_safe_defaults(): void
    {
        $result = AnalysisResult::normalize([
            'verdict' => 'definitely',
            'posting_status' => 'stale',
            'dealbreakers' => [['issue' => 'x', 'severity' => 'fatal', 'confidence' => 'maybe']],
            'gaps' => [['point' => 'Rust', 'severity' => 'huge']],
        ]);

        $this->assertSame('caution', $result['verdict']);
        $this->assertSame('unclear', $result['posting_status']);
        $this->assertSame('soft', $result['dealbreakers'][0]['severity']);
        $this->assertSame('likely', $result['dealbreakers'][0]['confidence']);
        $this->assertSame('other', $result['dealbreakers'][0]['category']);
        $this->assertSame('bonus', $result['gaps'][0]['severity']);
    }

    public function test_malformed_lists_are_dropped_rather_than_crashing(): void
    {
        $result = AnalysisResult::normalize([
            'dealbreakers' => 'none',
            'notes' => ['Real note', ['nested'], '', 7],
            'matches' => ['just a string', ['point' => 'PHP']],
            'gaps' => null,
        ]);

        $this->assertSame([], $result['dealbreakers']);
        $this->assertSame(['Real note', '7'], $result['notes']);
        $this->assertSame([['point' => 'PHP', 'evidence' => '']], $result['matches']);
        $this->assertSame([], $result['gaps']);
    }

    public function test_a_blank_timezone_note_becomes_null(): void
    {
        $this->assertNull(AnalysisResult::normalize(['timezone_note' => '  '])['timezone_note']);
    }

    public function test_blank_role_and_company_become_null(): void
    {
        $result = AnalysisResult::normalize(['role' => '  ', 'company' => '']);

        $this->assertNull($result['role']);
        $this->assertNull($result['company']);
    }
}
