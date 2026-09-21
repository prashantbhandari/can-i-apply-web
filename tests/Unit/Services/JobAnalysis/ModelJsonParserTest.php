<?php

namespace Tests\Unit\Services\JobAnalysis;

use App\Services\JobAnalysis\ModelJsonParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ModelJsonParserTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function recoverableReplies(): array
    {
        return [
            'clean json' => ['{"verdict": "apply"}'],
            'json fence' => ["```json\n{\"verdict\": \"apply\"}\n```"],
            'bare fence' => ["```\n{\"verdict\": \"apply\"}\n```"],
            'leading prose' => ['Here is the analysis: {"verdict": "apply"}'],
            'trailing prose' => ['{"verdict": "apply"} Hope that helps!'],
            'surrounding whitespace' => ["\n\n  {\"verdict\": \"apply\"}  \n"],
            'opening brace already consumed' => ['"verdict": "apply"}'],
            'object wrapped in a list' => ['[{"verdict": "apply"}]'],
        ];
    }

    #[DataProvider('recoverableReplies')]
    public function test_recovers_the_json_object_from(string $reply): void
    {
        $this->assertSame(['verdict' => 'apply'], (new ModelJsonParser)->parse($reply));
    }

    /**
     * @return array<string, array{string|null}>
     */
    public static function unrecoverableReplies(): array
    {
        return [
            'null' => [null],
            'empty string' => [''],
            'whitespace only' => ["  \n "],
            'plain prose' => ['I am sorry, I cannot help with that.'],
            'truncated json' => ['{"verdict": "apply", "headline": "Remote'],
            'json list' => ['[1, 2, 3]'],
            'json scalar' => ['42'],
        ];
    }

    #[DataProvider('unrecoverableReplies')]
    public function test_returns_null_for(?string $reply): void
    {
        $this->assertNull((new ModelJsonParser)->parse($reply));
    }

    public function test_keeps_nested_structures_intact(): void
    {
        $reply = '{"dealbreakers": [{"issue": "On-site", "severity": "absolute"}], "notes": []}';

        $this->assertSame(
            ['dealbreakers' => [['issue' => 'On-site', 'severity' => 'absolute']], 'notes' => []],
            (new ModelJsonParser)->parse($reply),
        );
    }
}
