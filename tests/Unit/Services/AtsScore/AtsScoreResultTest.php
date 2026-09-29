<?php

namespace Tests\Unit\Services\AtsScore;

use App\Services\AtsScore\AtsScoreResult;
use PHPUnit\Framework\TestCase;

class AtsScoreResultTest extends TestCase
{
    public function test_keeps_a_well_formed_reply_unchanged(): void
    {
        $reply = [
            'score' => 82,
            'summary' => 'Strong keyword alignment with a few gaps.',
            'matched_keywords' => [['keyword' => 'Laravel', 'evidence' => 'Built Laravel APIs.']],
            'missing_keywords' => [['keyword' => 'Kubernetes', 'importance' => 'required']],
            'section_checks' => [['section' => 'summary', 'status' => 'weak', 'note' => 'Very short.']],
            'formatting_issues' => [['issue' => 'No labelled dates', 'severity' => 'high']],
            'suggestions' => ['Add a metrics-driven bullet.'],
        ];

        $this->assertSame($reply, AtsScoreResult::normalize($reply));
    }

    public function test_an_empty_reply_becomes_a_zero_score_with_defaults(): void
    {
        $this->assertSame([
            'score' => 0,
            'summary' => '',
            'matched_keywords' => [],
            'missing_keywords' => [],
            'section_checks' => [],
            'formatting_issues' => [],
            'suggestions' => [],
        ], AtsScoreResult::normalize([]));
    }

    public function test_unknown_enum_values_fall_back_to_safe_defaults(): void
    {
        $result = AtsScoreResult::normalize([
            'missing_keywords' => [['keyword' => 'Go', 'importance' => 'critical']],
            'section_checks' => [['section' => 'skills', 'status' => 'absent']],
            'formatting_issues' => [['issue' => 'x', 'severity' => 'extreme']],
        ]);

        $this->assertSame('preferred', $result['missing_keywords'][0]['importance']);
        $this->assertSame('present', $result['section_checks'][0]['status']);
        $this->assertSame('medium', $result['formatting_issues'][0]['severity']);
    }

    public function test_malformed_lists_are_dropped_rather_than_crashing(): void
    {
        $result = AtsScoreResult::normalize([
            'matched_keywords' => 'none',
            'missing_keywords' => null,
            'suggestions' => ['Real suggestion', ['nested'], '', 7],
        ]);

        $this->assertSame([], $result['matched_keywords']);
        $this->assertSame([], $result['missing_keywords']);
        $this->assertSame(['Real suggestion', '7'], $result['suggestions']);
    }

    public function test_score_is_clamped_to_0_100(): void
    {
        $this->assertSame(0, AtsScoreResult::normalize(['score' => -5])['score']);
        $this->assertSame(100, AtsScoreResult::normalize(['score' => 150])['score']);
        $this->assertSame(0, AtsScoreResult::normalize(['score' => 'high'])['score']);
    }

    public function test_score_accepts_numeric_strings_and_floats(): void
    {
        $this->assertSame(75, AtsScoreResult::normalize(['score' => '75'])['score']);
        $this->assertSame(75, AtsScoreResult::normalize(['score' => 74.6])['score']);
    }
}
