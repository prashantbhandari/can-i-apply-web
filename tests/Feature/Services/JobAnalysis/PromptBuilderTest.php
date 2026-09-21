<?php

namespace Tests\Feature\Services\JobAnalysis;

use App\Services\JobAnalysis\ProfileSchema;
use App\Services\JobAnalysis\PromptBuilder;
use Tests\TestCase;

class PromptBuilderTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function profile(): array
    {
        $profile = ProfileSchema::defaults();
        $profile['location']['country'] = 'Nepal';

        return $profile;
    }

    public function test_places_the_profile_and_the_posting_in_the_template(): void
    {
        $prompt = app(PromptBuilder::class)->build($this->profile(), 'Senior PHP developer wanted, fully remote.');

        $this->assertStringContainsString("CANDIDATE PROFILE:\nSenior developer, 5 years experience.", $prompt);
        $this->assertStringContainsString('Based in Nepal', $prompt);
        $this->assertStringContainsString('Senior PHP developer wanted, fully remote.', $prompt);
        $this->assertStringContainsString('Respond with ONLY valid JSON', $prompt);
        $this->assertStringNotContainsString('{{profile}}', $prompt);
        $this->assertStringNotContainsString('{{jobText}}', $prompt);
    }

    public function test_cuts_an_overlong_posting_to_the_limit(): void
    {
        $posting = str_repeat('a', PromptBuilder::MAX_JOB_TEXT_LENGTH).'TAIL-MARKER';

        $prompt = app(PromptBuilder::class)->build($this->profile(), $posting);

        $this->assertStringContainsString(str_repeat('a', PromptBuilder::MAX_JOB_TEXT_LENGTH), $prompt);
        $this->assertStringNotContainsString('TAIL-MARKER', $prompt);
    }

    public function test_placeholder_text_inside_the_posting_is_left_alone(): void
    {
        $prompt = app(PromptBuilder::class)->build($this->profile(), 'Use {{profile}} as a template variable.');

        $this->assertStringContainsString('Use {{profile}} as a template variable.', $prompt);
    }
}
