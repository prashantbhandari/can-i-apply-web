<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Analysis;
use App\Models\JobChatMessage;
use App\Models\LlmSetting;
use App\Models\Resume;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class JobChatControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const ANTHROPIC_URL = 'https://api.anthropic.com/v1/messages';

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    private function fakeAnthropic(string $reply, int $status = 200): void
    {
        Http::preventStrayRequests();
        Http::fake([self::ANTHROPIC_URL => Http::response(['content' => [['type' => 'text', 'text' => $reply]]], $status)]);
    }

    public function test_saves_the_question_and_the_answer_and_returns_to_the_chat(): void
    {
        LlmSetting::factory()->create();
        $analysis = Analysis::factory()->create();
        $this->fakeAnthropic('  No — the posting limits hiring to the EU.  ');

        $this->post(route('analyses.chat.store', $analysis), ['question' => '  Does it accept remote developers from Nepal?  '])
            ->assertRedirect(route('analyses.show', $analysis).'#job-chat');

        $messages = $analysis->chatMessages()->oldest('id')->get();
        $this->assertCount(2, $messages);
        $this->assertSame([JobChatMessage::ROLE_USER, 'Does it accept remote developers from Nepal?'], [$messages[0]->role, $messages[0]->content]);
        $this->assertSame([JobChatMessage::ROLE_ASSISTANT, 'No — the posting limits hiring to the EU.'], [$messages[1]->role, $messages[1]->content]);
        $this->assertSame('anthropic', $messages[1]->provider);
    }

    public function test_sends_the_posting_resume_history_and_question_without_json_mode(): void
    {
        Resume::factory()->create(['extracted_text' => 'UNIQUE-RESUME-MARKER']);
        LlmSetting::factory()->openAiCompatible()->create();
        $analysis = Analysis::factory()->create(['job_text' => 'UNIQUE-JOB-MARKER']);
        JobChatMessage::factory()->for($analysis)->create(['content' => 'UNIQUE-EARLIER-QUESTION']);
        JobChatMessage::factory()->for($analysis)->fromAssistant()->create(['content' => 'UNIQUE-EARLIER-ANSWER']);
        Http::preventStrayRequests();
        Http::fake(['api.openai.com/*' => Http::response(['choices' => [['message' => ['content' => 'Yes.']]]])]);

        $this->post(route('analyses.chat.store', $analysis), ['question' => 'UNIQUE-NEW-QUESTION']);

        Http::assertSent(function (Request $request): bool {
            $prompt = $request['messages'][0]['content'];

            return str_contains($prompt, 'UNIQUE-RESUME-MARKER')
                && str_contains($prompt, 'UNIQUE-JOB-MARKER')
                && str_contains($prompt, 'Candidate: UNIQUE-EARLIER-QUESTION')
                && str_contains($prompt, 'Assistant: UNIQUE-EARLIER-ANSWER')
                && str_contains($prompt, 'UNIQUE-NEW-QUESTION')
                && ! isset($request['response_format']);
        });
    }

    public function test_a_failed_request_saves_nothing_and_keeps_the_question(): void
    {
        Exceptions::fake();
        LlmSetting::factory()->create();
        $analysis = Analysis::factory()->create();
        $this->fakeAnthropic('', 500);

        $this->post(route('analyses.chat.store', $analysis), ['question' => 'Is it remote?'])
            ->assertRedirect(route('analyses.show', $analysis).'#job-chat')
            ->assertSessionHasErrors('question')
            ->assertSessionHasInput('question', 'Is it remote?');

        $this->assertDatabaseCount('job_chat_messages', 0);
    }

    public function test_redirects_to_settings_when_no_api_key_is_saved(): void
    {
        LlmSetting::factory()->withoutKey()->create();
        $analysis = Analysis::factory()->create();
        Http::preventStrayRequests();

        $this->post(route('analyses.chat.store', $analysis), ['question' => 'Is it remote?'])
            ->assertRedirect(route('settings.edit'));

        Http::assertNothingSent();
        $this->assertDatabaseCount('job_chat_messages', 0);
    }

    public function test_requires_a_question(): void
    {
        $analysis = Analysis::factory()->create();
        Http::preventStrayRequests();

        $this->post(route('analyses.chat.store', $analysis), ['question' => ''])
            ->assertSessionHasErrors('question');

        Http::assertNothingSent();
    }

    public function test_the_analysis_page_shows_the_conversation(): void
    {
        $analysis = Analysis::factory()->create();
        JobChatMessage::factory()->for($analysis)->create(['content' => 'UNIQUE-QUESTION']);
        JobChatMessage::factory()->for($analysis)->fromAssistant()->create(['content' => 'UNIQUE-ANSWER']);

        $this->get(route('analyses.show', $analysis))
            ->assertOk()
            ->assertSee('Ask about this job')
            ->assertSeeInOrder(['UNIQUE-QUESTION', 'UNIQUE-ANSWER']);
    }

    public function test_clearing_deletes_only_this_analysis_conversation(): void
    {
        $analysis = Analysis::factory()->create();
        $other = Analysis::factory()->create();
        JobChatMessage::factory()->for($analysis)->count(2)->create();
        JobChatMessage::factory()->for($other)->create();

        $this->delete(route('analyses.chat.destroy', $analysis))
            ->assertRedirect(route('analyses.show', $analysis).'#job-chat');

        $this->assertSame(0, $analysis->chatMessages()->count());
        $this->assertSame(1, $other->chatMessages()->count());
    }

    public function test_cannot_ask_about_another_users_analysis(): void
    {
        $analysis = Analysis::factory()->for(User::factory())->create();
        Http::preventStrayRequests();

        $this->post(route('analyses.chat.store', $analysis), ['question' => 'Is it remote?'])
            ->assertNotFound();
    }
}
