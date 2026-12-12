<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Analysis;
use App\Models\LlmSetting;
use App\Models\Profile;
use App\Models\User;
use App\Services\JobAnalysis\Exceptions\LlmRequestFailed;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AnalysisControllerTest extends TestCase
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
    private function modelReply(array $overrides = []): array
    {
        return [
            'verdict' => 'skip',
            'headline' => 'On-site in Brisbane; you have no route there.',
            'role' => null,
            'company' => null,
            'posting_status' => 'active',
            'dealbreakers' => [[
                'issue' => 'Requires Brisbane location',
                'category' => 'location',
                'severity' => 'absolute',
                'evidence' => 'This role is based on-site in Brisbane.',
                'confidence' => 'certain',
            ]],
            'timezone_note' => null,
            'notes' => [],
            'matches' => [],
            'gaps' => [],
            ...$overrides,
        ];
    }

    /**
     * @param  array<string, mixed>|string  $reply
     */
    private function fakeAnthropic(array|string $reply, int $status = 200): void
    {
        $text = is_array($reply) ? json_encode($reply) : $reply;

        Http::preventStrayRequests();
        Http::fake([self::ANTHROPIC_URL => Http::response(['content' => [['type' => 'text', 'text' => $text]]], $status)]);
    }

    private function jobText(string $line = 'Senior PHP developer, on-site in Brisbane.'): string
    {
        return rtrim($line.' '.str_repeat('We build things. ', 20));
    }

    private function readyToAnalyse(): void
    {
        Profile::factory()->create();
        LlmSetting::factory()->create();
    }

    public function test_valid_posting_saves_the_analysis_and_redirects_to_it(): void
    {
        $this->readyToAnalyse();
        $this->fakeAnthropic($this->modelReply());

        $response = $this->post(route('analyses.store'), [
            'job_title' => 'PHP developer at Acme',
            'job_text' => $this->jobText(),
        ]);

        $analysis = Analysis::sole();
        $response->assertRedirect(route('analyses.show', $analysis));
        $this->assertSame('PHP developer at Acme', $analysis->job_title);
        $this->assertSame($this->jobText(), $analysis->job_text);
        $this->assertSame('skip', $analysis->verdict);
        $this->assertSame('On-site in Brisbane; you have no route there.', $analysis->result['headline']);
        $this->assertSame('anthropic', $analysis->provider);
        $this->assertSame('claude-sonnet-5', $analysis->model);
        $this->assertNull($analysis->parse_error);
    }

    public function test_blank_title_is_derived_from_role_and_company(): void
    {
        $this->readyToAnalyse();
        $this->fakeAnthropic($this->modelReply(['role' => 'Backend Engineer', 'company' => 'Acme Co']));

        $this->post(route('analyses.store'), ['job_text' => $this->jobText()]);

        $this->assertSame('Backend Engineer at Acme Co', Analysis::sole()->job_title);
    }

    public function test_blank_title_is_derived_from_role_alone(): void
    {
        $this->readyToAnalyse();
        $this->fakeAnthropic($this->modelReply(['role' => 'Backend Engineer', 'company' => null]));

        $this->post(route('analyses.store'), ['job_text' => $this->jobText()]);

        $this->assertSame('Backend Engineer', Analysis::sole()->job_title);
    }

    public function test_blank_title_is_derived_from_company_alone(): void
    {
        $this->readyToAnalyse();
        $this->fakeAnthropic($this->modelReply(['role' => null, 'company' => 'Acme Co']));

        $this->post(route('analyses.store'), ['job_text' => $this->jobText()]);

        $this->assertSame('Acme Co', Analysis::sole()->job_title);
    }

    public function test_blank_title_stays_null_when_role_and_company_are_both_missing(): void
    {
        $this->readyToAnalyse();
        $this->fakeAnthropic($this->modelReply(['role' => null, 'company' => null]));

        $jobText = "Staff Engineer at Globex\n".str_repeat('We build things. ', 20);
        $this->post(route('analyses.store'), ['job_text' => $jobText]);

        $analysis = Analysis::sole();
        $this->assertNull($analysis->job_title);
        $this->assertSame('Staff Engineer at Globex', $analysis->display_title);
    }

    public function test_a_submitted_title_is_never_overwritten_by_extracted_role_and_company(): void
    {
        $this->readyToAnalyse();
        $this->fakeAnthropic($this->modelReply(['role' => 'Backend Engineer', 'company' => 'Acme Co']));

        $this->post(route('analyses.store'), [
            'job_title' => 'My Own Title',
            'job_text' => $this->jobText(),
        ]);

        $this->assertSame('My Own Title', Analysis::sole()->job_title);
    }

    public function test_reanalyse_derives_a_title_when_the_original_had_none(): void
    {
        $this->readyToAnalyse();
        $original = Analysis::factory()->unparsed()->create(['job_title' => null, 'job_text' => $this->jobText('RERUN-ME')]);
        $this->fakeAnthropic($this->modelReply(['role' => 'Backend Engineer', 'company' => 'Acme Co']));

        $this->post(route('analyses.reanalyse', $original));

        $fresh = Analysis::query()->latest('id')->first();
        $this->assertSame('Backend Engineer at Acme Co', $fresh->job_title);
    }

    public function test_sends_the_profile_and_the_posting_to_anthropic(): void
    {
        $this->readyToAnalyse();
        $this->fakeAnthropic($this->modelReply());
        $key = LlmSetting::current()->api_key;

        $this->post(route('analyses.store'), ['job_text' => $this->jobText('UNIQUE-POSTING-MARKER')]);

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) use ($key): bool {
            $prompt = $request['messages'][0]['content'];

            return $request->url() === self::ANTHROPIC_URL
                && $request->hasHeader('x-api-key', $key)
                && $request->hasHeader('anthropic-version', '2023-06-01')
                && $request['model'] === 'claude-sonnet-5'
                && count($request['messages']) === 1
                && str_contains($prompt, 'UNIQUE-POSTING-MARKER')
                && str_contains($prompt, 'Based in Nepal')
                && str_contains($prompt, 'Primary stack: PHP, Laravel.');
        });
    }

    public function test_result_page_shows_the_verdict_and_blockers(): void
    {
        $this->readyToAnalyse();
        $this->fakeAnthropic($this->modelReply());

        $this->followingRedirects()
            ->post(route('analyses.store'), ['job_text' => $this->jobText()])
            ->assertOk()
            ->assertSeeInOrder(['skip', 'On-site in Brisbane; you have no route there.', 'Blockers', 'Requires Brisbane location'])
            ->assertSee('This role is based on-site in Brisbane.')
            ->assertDontSee('Concerns')
            ->assertDontSee('Analysis failed');
    }

    public function test_result_page_renders_every_section_of_the_analysis(): void
    {
        $analysis = Analysis::factory()->create(['result' => $this->modelReply([
            'verdict' => 'caution',
            'posting_status' => 'evergreen',
            'dealbreakers' => [
                ['issue' => 'Soft one', 'category' => 'timezone', 'severity' => 'soft', 'evidence' => 'Overlap with PST', 'confidence' => 'likely'],
                ['issue' => 'Hard one', 'category' => 'location', 'severity' => 'absolute', 'evidence' => 'Must live in Brisbane', 'confidence' => 'certain'],
            ],
            'timezone_note' => 'Overlaps 3 hours with PST.',
            'notes' => ['Expect on-call rotation'],
            'matches' => [['point' => 'PHP', 'evidence' => '5+ years of PHP']],
            'gaps' => [['point' => 'Go', 'severity' => 'hard'], ['point' => 'Kafka', 'severity' => 'bonus']],
        ])]);

        $this->get(route('analyses.show', $analysis))
            ->assertOk()
            ->assertSee('caution')
            ->assertSee('open expressions-of-interest page')
            ->assertSeeInOrder(['Blockers', 'Hard one', 'Concerns', 'Soft one', 'inferred'])
            ->assertSee('Overlaps 3 hours with PST.')
            ->assertSee('Expect on-call rotation')
            ->assertSee('Matches (1)')
            ->assertSee('5+ years of PHP')
            ->assertSee('Gaps (2)')
            ->assertSee('Kafka (bonus)');
    }

    public function test_result_page_escapes_text_that_came_from_the_model_and_the_posting(): void
    {
        $analysis = Analysis::factory()->create([
            'job_title' => '<script>alert("title")</script>',
            'job_text' => '<img src=x onerror=alert("posting")>',
            'result' => $this->modelReply([
                'headline' => '<script>alert("headline")</script>',
                'dealbreakers' => [['issue' => '<b>issue</b>', 'category' => 'other', 'severity' => 'absolute', 'evidence' => '<script>alert("evidence")</script>', 'confidence' => 'certain']],
            ]),
        ]);

        $this->get(route('analyses.show', $analysis))
            ->assertOk()
            ->assertDontSee('<script>alert("headline")</script>', false)
            ->assertDontSee('<script>alert("evidence")</script>', false)
            ->assertDontSee('<script>alert("title")</script>', false)
            ->assertDontSee('<img src=x', false)
            ->assertDontSee('<b>issue</b>', false)
            ->assertSee('&lt;script&gt;alert(', false);
    }

    public function test_reply_that_is_not_json_is_saved_and_shown_as_a_failure(): void
    {
        $this->readyToAnalyse();
        $this->fakeAnthropic('I am sorry, I cannot help with that.');

        $this->followingRedirects()
            ->post(route('analyses.store'), ['job_text' => $this->jobText()])
            ->assertOk()
            ->assertSee('Analysis failed')
            ->assertSee('The model did not return valid JSON.')
            ->assertSee('I am sorry, I cannot help with that.');

        $analysis = Analysis::sole();
        $this->assertNull($analysis->verdict);
        $this->assertNull($analysis->result);
        $this->assertSame('I am sorry, I cannot help with that.', $analysis->raw);
        $this->assertSame('could not parse JSON from model output', $analysis->parse_error);
    }

    public function test_json_wrapped_in_a_code_fence_is_still_parsed(): void
    {
        $this->readyToAnalyse();
        $this->fakeAnthropic("```json\n".json_encode($this->modelReply(['verdict' => 'apply', 'dealbreakers' => []]))."\n```");

        $this->post(route('analyses.store'), ['job_text' => $this->jobText()]);

        $this->assertSame('apply', Analysis::sole()->verdict);
    }

    public function test_calls_gemini_with_the_key_header_and_json_mode(): void
    {
        Profile::factory()->create();
        LlmSetting::factory()->gemini()->create(['api_key' => 'gem-key']);
        Http::preventStrayRequests();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => json_encode($this->modelReply(['verdict' => 'apply', 'dealbreakers' => []]))]]]]],
        ])]);

        $this->post(route('analyses.store'), ['job_text' => $this->jobText()]);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-flash-latest:generateContent'
            && $request->hasHeader('x-goog-api-key', 'gem-key')
            && $request['generationConfig'] === ['responseMimeType' => 'application/json']);
        $analysis = Analysis::sole();
        $this->assertSame('apply', $analysis->verdict);
        $this->assertSame('gemini', $analysis->provider);
    }

    public function test_calls_an_openai_compatible_server_at_the_configured_base_url(): void
    {
        Profile::factory()->create();
        LlmSetting::factory()->openAiCompatible()->create([
            'api_key' => 'oa-key',
            'model' => 'llama-3',
            'base_url' => 'https://llm.example.test/v1/',
        ]);
        Http::preventStrayRequests();
        Http::fake(['llm.example.test/*' => Http::response([
            'choices' => [['message' => ['content' => json_encode($this->modelReply())]]],
        ])]);

        $this->post(route('analyses.store'), ['job_text' => $this->jobText()]);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://llm.example.test/v1/chat/completions'
            && $request->hasHeader('Authorization', 'Bearer oa-key')
            && $request['model'] === 'llama-3'
            && $request['response_format'] === ['type' => 'json_object']
            && ! isset($request['max_tokens']));
        $this->assertSame('skip', Analysis::sole()->verdict);
    }

    public function test_sends_the_user_to_settings_when_no_api_key_is_saved(): void
    {
        Profile::factory()->create();
        LlmSetting::factory()->withoutKey()->create();
        Http::preventStrayRequests();

        $this->post(route('analyses.store'), ['job_text' => $this->jobText()])
            ->assertRedirect(route('settings.edit'))
            ->assertSessionHas('warning', 'No API key set. Add one in Settings before analysing a posting.');

        Http::assertNothingSent();
        $this->assertDatabaseCount('analyses', 0);
    }

    public function test_sends_the_user_to_the_profile_when_it_is_incomplete(): void
    {
        Profile::factory()->incomplete()->create();
        LlmSetting::factory()->create();
        Http::preventStrayRequests();

        $this->post(route('analyses.store'), ['job_text' => $this->jobText()])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('warning', 'Your profile is missing details the analysis depends on.');

        Http::assertNothingSent();
        $this->assertDatabaseCount('analyses', 0);
    }

    public function test_the_profile_page_says_what_the_analysis_is_missing(): void
    {
        Profile::factory()->incomplete()->create();
        LlmSetting::factory()->create();
        Http::preventStrayRequests();

        $this->followingRedirects()
            ->post(route('analyses.store'), ['job_text' => $this->jobText()])
            ->assertSee('Your profile is missing details the analysis depends on.')
            ->assertSee('Still needed before analysis works:')
            ->assertSee('Primary stack is required (add at least one).')
            ->assertSee('Timezone is required.');
    }

    public function test_rejects_a_missing_posting(): void
    {
        $this->readyToAnalyse();
        Http::preventStrayRequests();

        $this->post(route('analyses.store'), [])
            ->assertSessionHasErrors(['job_text' => 'Paste the job description to analyse.']);

        Http::assertNothingSent();
    }

    public function test_rejects_a_posting_that_is_too_short_to_be_real(): void
    {
        $this->readyToAnalyse();
        Http::preventStrayRequests();

        $this->post(route('analyses.store'), ['job_text' => str_repeat('a', 199)])
            ->assertSessionHasErrors(['job_text' => 'That looks too short to be a full job posting. Paste the whole description (at least 200 characters).']);

        Http::assertNothingSent();
        $this->assertDatabaseCount('analyses', 0);
    }

    public function test_accepts_a_posting_of_exactly_the_minimum_length(): void
    {
        $this->readyToAnalyse();
        $this->fakeAnthropic($this->modelReply());

        $this->post(route('analyses.store'), ['job_text' => str_repeat('a', 200)])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('analyses', 1);
    }

    public function test_rejects_a_posting_over_the_maximum_length(): void
    {
        $this->readyToAnalyse();
        Http::preventStrayRequests();

        $this->post(route('analyses.store'), ['job_text' => str_repeat('a', 30001)])
            ->assertSessionHasErrors('job_text');

        Http::assertNothingSent();
    }

    public function test_provider_error_sends_the_user_back_with_the_posting_kept_and_nothing_saved(): void
    {
        $this->readyToAnalyse();
        Exceptions::fake();
        Http::preventStrayRequests();
        Http::fake([self::ANTHROPIC_URL => Http::response(['error' => ['message' => 'invalid x-api-key']], 401)]);

        $this->from(route('analyses.create'))
            ->post(route('analyses.store'), ['job_text' => $this->jobText('MY-PASTED-TEXT')])
            ->assertRedirect(route('analyses.create'))
            ->assertSessionHasErrors('analysis')
            ->assertSessionHasInput('job_text', $this->jobText('MY-PASTED-TEXT'));

        Exceptions::assertReported(fn (LlmRequestFailed $e): bool => str_starts_with($e->getMessage(), 'HTTP 401'));
        $this->assertDatabaseCount('analyses', 0);
    }

    public function test_provider_error_message_and_pasted_posting_are_shown_on_the_form(): void
    {
        $this->readyToAnalyse();
        Exceptions::fake();
        Http::preventStrayRequests();
        Http::fake([self::ANTHROPIC_URL => Http::response(['error' => ['message' => 'invalid x-api-key']], 401)]);

        $this->from(route('analyses.create'))
            ->followingRedirects()
            ->post(route('analyses.store'), ['job_text' => $this->jobText('MY-PASTED-TEXT')])
            ->assertOk()
            ->assertSee('The analysis failed. HTTP 401')
            ->assertSee('invalid x-api-key')
            ->assertSee('MY-PASTED-TEXT');
    }

    public function test_unreachable_provider_is_reported_without_saving_anything(): void
    {
        $this->readyToAnalyse();
        Exceptions::fake();
        Http::preventStrayRequests();
        Http::fake([self::ANTHROPIC_URL => Http::failedConnection()]);

        $this->from(route('analyses.create'))
            ->post(route('analyses.store'), ['job_text' => $this->jobText()])
            ->assertRedirect(route('analyses.create'))
            ->assertSessionHasErrors('analysis');

        $this->assertDatabaseCount('analyses', 0);
    }

    public function test_reanalyse_runs_the_same_posting_again_as_a_new_analysis(): void
    {
        $this->readyToAnalyse();
        $original = Analysis::factory()->unparsed()->create(['job_title' => 'Acme PHP', 'job_text' => $this->jobText('RERUN-ME')]);
        $this->fakeAnthropic($this->modelReply(['verdict' => 'apply', 'dealbreakers' => []]));

        $response = $this->post(route('analyses.reanalyse', $original));

        $fresh = Analysis::query()->latest('id')->first();
        $response->assertRedirect(route('analyses.show', $fresh));
        $this->assertNotSame($original->id, $fresh->id);
        $this->assertSame('Acme PHP', $fresh->job_title);
        $this->assertSame($this->jobText('RERUN-ME'), $fresh->job_text);
        $this->assertSame('apply', $fresh->verdict);
        $this->assertDatabaseCount('analyses', 2);
        Http::assertSent(fn (Request $request): bool => str_contains($request['messages'][0]['content'], 'RERUN-ME'));
    }

    public function test_index_lists_analyses_newest_first_with_their_verdicts(): void
    {
        Analysis::factory()->create(['job_title' => 'Oldest role', 'verdict' => 'apply']);
        Analysis::factory()->skip()->create(['job_title' => 'Middle role']);
        Analysis::factory()->unparsed()->create(['job_title' => 'Newest role']);

        $this->get(route('analyses.index'))
            ->assertOk()
            ->assertSeeInOrder(['failed', 'Newest role', 'skip', 'Middle role', 'apply', 'Oldest role']);
    }

    public function test_index_labels_untitled_postings_by_their_first_line(): void
    {
        Analysis::factory()->create(['job_title' => null, 'job_text' => "Staff Engineer at Globex\nMore text below."]);

        $this->get(route('analyses.index'))->assertSee('Staff Engineer at Globex');
    }

    public function test_index_invites_a_first_analysis_when_empty(): void
    {
        $this->get(route('analyses.index'))
            ->assertOk()
            ->assertSee('Nothing here yet.');
    }

    public function test_show_returns_404_for_an_unknown_analysis(): void
    {
        $this->get(route('analyses.show', 999))->assertNotFound();
    }

    public function test_updates_the_job_title(): void
    {
        $analysis = Analysis::factory()->create(['job_title' => 'Old title']);

        $this->patch(route('analyses.title.update', $analysis), ['job_title' => 'New title'])
            ->assertRedirect()
            ->assertSessionHas('status', 'Title updated.');

        $this->assertSame('New title', $analysis->fresh()->job_title);
    }

    public function test_clearing_the_title_falls_back_to_the_derived_title(): void
    {
        $analysis = Analysis::factory()->create(['job_title' => 'Old title', 'job_text' => "Backend Engineer\nMore detail."]);

        $this->patch(route('analyses.title.update', $analysis), ['job_title' => '']);

        $fresh = $analysis->fresh();
        $this->assertNull($fresh->job_title);
        $this->assertSame('Backend Engineer', $fresh->display_title);
    }

    public function test_update_title_rejects_a_title_over_200_characters(): void
    {
        $analysis = Analysis::factory()->create(['job_title' => 'Old title']);

        $this->patch(route('analyses.title.update', $analysis), ['job_title' => str_repeat('a', 201)])
            ->assertSessionHasErrors('job_title');

        $this->assertSame('Old title', $analysis->fresh()->job_title);
    }

    public function test_show_page_renders_an_editable_title_with_an_edit_trigger(): void
    {
        $analysis = Analysis::factory()->create(['job_title' => 'A real title']);

        $this->get(route('analyses.show', $analysis))
            ->assertOk()
            ->assertSee('data-title-edit-trigger', false)
            ->assertSee('name="job_title"', false);
    }

    public function test_show_page_escapes_the_title_in_the_editable_input(): void
    {
        $analysis = Analysis::factory()->create(['job_title' => '"><script>alert("title")</script>']);

        $this->get(route('analyses.show', $analysis))
            ->assertOk()
            ->assertDontSee('"><script>alert("title")</script>', false);
    }

    public function test_update_title_returns_404_for_an_unknown_analysis(): void
    {
        $this->patch(route('analyses.title.update', 999), ['job_title' => 'New title'])
            ->assertNotFound();
    }

    public function test_destroy_deletes_the_analysis(): void
    {
        $analysis = Analysis::factory()->create();
        $other = Analysis::factory()->create();

        $this->delete(route('analyses.destroy', $analysis))
            ->assertRedirect(route('analyses.index'))
            ->assertSessionHas('status', 'Analysis deleted.');

        $this->assertModelMissing($analysis);
        $this->assertModelExists($other);
    }

    public function test_create_page_renders_the_paste_form(): void
    {
        $this->get(route('analyses.create'))
            ->assertOk()
            ->assertSee('Can I take this job?')
            ->assertSee('name="job_text"', false);
    }
}
