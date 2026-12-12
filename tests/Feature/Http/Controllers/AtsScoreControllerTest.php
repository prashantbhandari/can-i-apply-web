<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Analysis;
use App\Models\AtsScore;
use App\Models\LlmSetting;
use App\Models\TailoredResume;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AtsScoreControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const ANTHROPIC_URL = 'https://api.anthropic.com/v1/messages';

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function scoreReply(array $overrides = []): array
    {
        return array_replace_recursive([
            'score' => 82,
            'summary' => 'Strong keyword alignment with a few gaps.',
            'matched_keywords' => [['keyword' => 'Laravel', 'evidence' => 'Built Laravel APIs.']],
            'missing_keywords' => [['keyword' => 'Kubernetes', 'importance' => 'preferred']],
            'section_checks' => [['section' => 'summary', 'status' => 'present', 'note' => '']],
            'formatting_issues' => [],
            'suggestions' => ['Add a metrics-driven bullet.'],
        ], $overrides);
    }

    private function fakeAnthropic(string $reply, int $status = 200): void
    {
        Http::preventStrayRequests();
        Http::fake([self::ANTHROPIC_URL => Http::response(['content' => [['type' => 'text', 'text' => $reply]]], $status)]);
    }

    public function test_generates_an_ats_score_and_redirects_to_the_tailored_resume(): void
    {
        LlmSetting::factory()->create();
        $analysis = Analysis::factory()->create();
        $tailored = TailoredResume::factory()->for($analysis)->create();
        $this->fakeAnthropic(json_encode($this->scoreReply()));

        $response = $this->post(route('analyses.tailored-resume.ats-score.store', $analysis));

        $response->assertRedirect(route('analyses.tailored-resume.show', $analysis));

        $atsScore = AtsScore::sole();
        $this->assertSame($tailored->id, $atsScore->tailored_resume_id);
        $this->assertSame(82, $atsScore->score);
        $this->assertSame('Laravel', $atsScore->breakdown['matched_keywords'][0]['keyword']);
        $this->assertNull($atsScore->parse_error);
        $this->assertSame('anthropic', $atsScore->provider);
        $this->assertSame('claude-sonnet-5', $atsScore->model);
    }

    public function test_missing_keywords_already_present_in_the_resume_are_dropped(): void
    {
        LlmSetting::factory()->create();
        $analysis = Analysis::factory()->create();
        TailoredResume::factory()->for($analysis)->create(['content' => 'Senior PHP Developer with Laravel and Vue 3 experience.']);
        $this->fakeAnthropic(json_encode($this->scoreReply([
            'missing_keywords' => [
                ['keyword' => 'Vue 3', 'importance' => 'required'],
                ['keyword' => 'Kubernetes', 'importance' => 'preferred'],
            ],
        ])));

        $this->post(route('analyses.tailored-resume.ats-score.store', $analysis));

        $missing = AtsScore::sole()->breakdown['missing_keywords'];
        $this->assertSame([['keyword' => 'Kubernetes', 'importance' => 'preferred']], $missing);
    }

    public function test_sends_the_tailored_resume_content_and_the_job_posting_to_the_llm(): void
    {
        LlmSetting::factory()->create();
        $analysis = Analysis::factory()->create(['job_text' => 'UNIQUE-JOB-MARKER we need a senior developer']);
        TailoredResume::factory()->for($analysis)->create(['content' => 'UNIQUE-RESUME-MARKER seven years of experience']);
        $this->fakeAnthropic(json_encode($this->scoreReply()));

        $this->post(route('analyses.tailored-resume.ats-score.store', $analysis));

        Http::assertSent(function (Request $request): bool {
            $prompt = $request['messages'][0]['content'];

            return str_contains($prompt, 'UNIQUE-RESUME-MARKER') && str_contains($prompt, 'UNIQUE-JOB-MARKER');
        });
    }

    public function test_regenerating_replaces_the_existing_ats_score(): void
    {
        LlmSetting::factory()->create();
        $analysis = Analysis::factory()->create();
        TailoredResume::factory()->for($analysis)->create();
        Http::preventStrayRequests();
        Http::fake([self::ANTHROPIC_URL => Http::sequence()
            ->push(['content' => [['type' => 'text', 'text' => json_encode($this->scoreReply(['score' => 60]))]]])
            ->push(['content' => [['type' => 'text', 'text' => json_encode($this->scoreReply(['score' => 90]))]]])]);

        $this->post(route('analyses.tailored-resume.ats-score.store', $analysis));
        $this->post(route('analyses.tailored-resume.ats-score.store', $analysis));

        $this->assertDatabaseCount('ats_scores', 1);
        $this->assertSame(90, AtsScore::sole()->score);
    }

    public function test_redirects_to_settings_when_no_api_key_is_saved(): void
    {
        LlmSetting::factory()->withoutKey()->create();
        $analysis = Analysis::factory()->create();
        TailoredResume::factory()->for($analysis)->create();
        Http::preventStrayRequests();

        $this->post(route('analyses.tailored-resume.ats-score.store', $analysis))
            ->assertRedirect(route('settings.edit'))
            ->assertSessionHas('warning', 'No API key set. Add one in Settings before analysing a posting.');

        Http::assertNothingSent();
        $this->assertDatabaseCount('ats_scores', 0);
    }

    public function test_provider_error_sends_the_user_back_with_nothing_saved(): void
    {
        LlmSetting::factory()->create();
        $analysis = Analysis::factory()->create();
        TailoredResume::factory()->for($analysis)->create();
        Exceptions::fake();
        Http::preventStrayRequests();
        Http::fake([self::ANTHROPIC_URL => Http::response(['error' => ['message' => 'invalid x-api-key']], 401)]);

        $this->post(route('analyses.tailored-resume.ats-score.store', $analysis))
            ->assertRedirect(route('analyses.tailored-resume.show', $analysis))
            ->assertSessionHasErrors('ats_score');

        $this->assertDatabaseCount('ats_scores', 0);
    }

    public function test_a_reply_that_is_not_json_is_saved_with_a_parse_error_and_no_score(): void
    {
        LlmSetting::factory()->create();
        $analysis = Analysis::factory()->create();
        TailoredResume::factory()->for($analysis)->create();
        $this->fakeAnthropic('Sorry, I cannot help with that.');

        $this->post(route('analyses.tailored-resume.ats-score.store', $analysis));

        $atsScore = AtsScore::sole();
        $this->assertNull($atsScore->score);
        $this->assertNull($atsScore->breakdown);
        $this->assertSame('Sorry, I cannot help with that.', $atsScore->raw);
        $this->assertSame('The model did not return valid JSON.', $atsScore->parse_error);
    }

    public function test_store_returns_404_when_no_tailored_resume_exists_yet(): void
    {
        $analysis = Analysis::factory()->create();

        $this->post(route('analyses.tailored-resume.ats-score.store', $analysis))->assertNotFound();
    }

    public function test_regenerating_the_tailored_resume_clears_the_stale_ats_score(): void
    {
        LlmSetting::factory()->create();
        $analysis = Analysis::factory()->create();
        $tailored = TailoredResume::factory()->for($analysis)->create();
        AtsScore::factory()->for($tailored)->create();
        Http::preventStrayRequests();
        Http::fake([self::ANTHROPIC_URL => Http::response(['content' => [['type' => 'text', 'text' => json_encode([
            'contact' => ['name' => 'Jane Doe', 'title' => null, 'email' => null, 'phone' => null, 'location' => null, 'links' => []],
            'summary' => null,
            'experience' => [],
            'education' => [],
            'skills' => [],
            'otherSections' => [],
            'sectionOrder' => [],
        ])]]])]);

        $this->post(route('analyses.tailored-resume.store', $analysis));

        $this->assertDatabaseCount('ats_scores', 0);
    }

    public function test_manually_editing_the_tailored_resume_clears_the_stale_ats_score(): void
    {
        $analysis = Analysis::factory()->create();
        $tailored = TailoredResume::factory()->for($analysis)->create();
        AtsScore::factory()->for($tailored)->create();

        $this->patch(route('analyses.tailored-resume.update', $analysis), ['content' => 'Hand-edited content.']);

        $this->assertDatabaseCount('ats_scores', 0);
    }

    public function test_destroy_removes_the_ats_score(): void
    {
        $analysis = Analysis::factory()->create();
        $tailored = TailoredResume::factory()->for($analysis)->create();
        $atsScore = AtsScore::factory()->for($tailored)->create();

        $this->delete(route('analyses.tailored-resume.ats-score.destroy', $analysis))
            ->assertRedirect(route('analyses.tailored-resume.show', $analysis))
            ->assertSessionHas('status', 'ATS score removed.');

        $this->assertModelMissing($atsScore);
    }
}
