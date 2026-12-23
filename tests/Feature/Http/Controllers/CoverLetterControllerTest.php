<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Analysis;
use App\Models\CoverLetter;
use App\Models\LlmSetting;
use App\Models\Resume;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Smalot\PdfParser\Parser as PdfParser;
use Tests\TestCase;
use ZipArchive;

class CoverLetterControllerTest extends TestCase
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

    public function test_generates_a_cover_letter_and_redirects_to_it(): void
    {
        $resume = Resume::factory()->create();
        LlmSetting::factory()->create();
        $analysis = Analysis::factory()->create();
        $this->fakeAnthropic("  Dear Hiring Manager,\n\nUNIQUE-LETTER-BODY\n\nSincerely,\nJane Doe  ");

        $this->post(route('analyses.cover-letter.store', $analysis))
            ->assertRedirect(route('analyses.cover-letter.show', $analysis));

        $letter = CoverLetter::sole();
        $this->assertSame($analysis->id, $letter->analysis_id);
        $this->assertSame($resume->id, $letter->resume_id);
        $this->assertStringStartsWith('Dear Hiring Manager,', $letter->content);
        $this->assertStringEndsWith('Jane Doe', $letter->content);
        $this->assertSame('anthropic', $letter->provider);
    }

    public function test_sends_the_resume_and_posting_to_the_llm_without_json_mode(): void
    {
        Resume::factory()->create(['extracted_text' => 'UNIQUE-RESUME-MARKER']);
        LlmSetting::factory()->openAiCompatible()->create();
        $analysis = Analysis::factory()->create(['job_text' => 'UNIQUE-JOB-MARKER']);
        Http::preventStrayRequests();
        Http::fake(['api.openai.com/*' => Http::response(['choices' => [['message' => ['content' => 'Dear Hiring Manager, hi.']]]])]);

        $this->post(route('analyses.cover-letter.store', $analysis));

        Http::assertSent(function (Request $request): bool {
            $prompt = $request['messages'][0]['content'];

            return str_contains($prompt, 'UNIQUE-RESUME-MARKER')
                && str_contains($prompt, 'UNIQUE-JOB-MARKER')
                && ! isset($request['response_format']);
        });
    }

    public function test_regenerating_replaces_the_existing_cover_letter(): void
    {
        Resume::factory()->create();
        LlmSetting::factory()->create();
        $analysis = Analysis::factory()->create();
        Http::preventStrayRequests();
        Http::fake([self::ANTHROPIC_URL => Http::sequence()
            ->push(['content' => [['type' => 'text', 'text' => 'First version.']]])
            ->push(['content' => [['type' => 'text', 'text' => 'Second version.']]])]);

        $this->post(route('analyses.cover-letter.store', $analysis));
        $this->post(route('analyses.cover-letter.store', $analysis));

        $this->assertDatabaseCount('cover_letters', 1);
        $this->assertSame('Second version.', CoverLetter::sole()->content);
    }

    public function test_redirects_to_profile_when_no_resume_has_been_uploaded(): void
    {
        LlmSetting::factory()->create();
        $analysis = Analysis::factory()->create();
        Http::preventStrayRequests();

        $this->post(route('analyses.cover-letter.store', $analysis))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('warning', 'Upload a resume before generating a cover letter.');

        Http::assertNothingSent();
        $this->assertDatabaseCount('cover_letters', 0);
    }

    public function test_redirects_to_settings_when_no_api_key_is_saved(): void
    {
        Resume::factory()->create();
        LlmSetting::factory()->withoutKey()->create();
        $analysis = Analysis::factory()->create();
        Http::preventStrayRequests();

        $this->post(route('analyses.cover-letter.store', $analysis))
            ->assertRedirect(route('settings.edit'));

        Http::assertNothingSent();
        $this->assertDatabaseCount('cover_letters', 0);
    }

    public function test_provider_error_sends_the_user_back_to_the_analysis_with_nothing_saved(): void
    {
        Resume::factory()->create();
        LlmSetting::factory()->create();
        $analysis = Analysis::factory()->create();
        Exceptions::fake();
        $this->fakeAnthropic('', 401);

        $this->post(route('analyses.cover-letter.store', $analysis))
            ->assertRedirect(route('analyses.show', $analysis))
            ->assertSessionHasErrors('cover_letter');

        $this->assertDatabaseCount('cover_letters', 0);
    }

    public function test_an_empty_reply_is_reported_and_nothing_is_saved(): void
    {
        Resume::factory()->create();
        LlmSetting::factory()->create();
        $analysis = Analysis::factory()->create();
        Exceptions::fake();
        $this->fakeAnthropic('   ');

        $this->post(route('analyses.cover-letter.store', $analysis))
            ->assertSessionHasErrors('cover_letter');

        $this->assertDatabaseCount('cover_letters', 0);
    }

    public function test_show_returns_404_when_no_cover_letter_exists_yet(): void
    {
        $analysis = Analysis::factory()->create();

        $this->get(route('analyses.cover-letter.show', $analysis))->assertNotFound();
    }

    public function test_show_displays_the_content_with_download_links(): void
    {
        $analysis = Analysis::factory()->create();
        CoverLetter::factory()->for($analysis)->create(['content' => 'UNIQUE-LETTER-CONTENT']);

        $this->get(route('analyses.cover-letter.show', $analysis))
            ->assertOk()
            ->assertSee('UNIQUE-LETTER-CONTENT')
            ->assertSee(route('analyses.cover-letter.download', [$analysis, 'docx']), false)
            ->assertSee(route('analyses.cover-letter.download', [$analysis, 'pdf']), false);
    }

    public function test_analysis_pages_offer_a_generate_button_then_a_link(): void
    {
        $analysis = Analysis::factory()->create();

        $this->get(route('analyses.show', $analysis))
            ->assertOk()
            ->assertSee(route('analyses.cover-letter.store', $analysis), false);

        CoverLetter::factory()->for($analysis)->create();

        $this->get(route('analyses.index'))
            ->assertOk()
            ->assertSee(route('analyses.cover-letter.show', $analysis), false);
    }

    public function test_download_txt_returns_the_content_as_a_text_attachment(): void
    {
        $analysis = Analysis::factory()->create(['job_title' => 'Backend Engineer at Acme']);
        CoverLetter::factory()->for($analysis)->create(['content' => 'UNIQUE-LETTER-CONTENT']);

        $this->get(route('analyses.cover-letter.download', [$analysis, 'txt']))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="backend-engineer-at-acme-cover-letter.txt"')
            ->assertSeeText('UNIQUE-LETTER-CONTENT');
    }

    public function test_download_returns_404_when_no_cover_letter_exists_yet(): void
    {
        $analysis = Analysis::factory()->create();

        $this->get(route('analyses.cover-letter.download', [$analysis, 'pdf']))->assertNotFound();
    }

    public function test_download_rejects_unknown_formats(): void
    {
        $analysis = Analysis::factory()->create();
        CoverLetter::factory()->for($analysis)->create();

        $this->get(route('analyses.cover-letter.download', [$analysis, 'exe']))->assertNotFound();
    }

    public function test_edited_content_is_reflected_in_the_pdf_and_word_downloads(): void
    {
        $analysis = Analysis::factory()->create(['job_title' => 'Backend Engineer at Acme']);
        CoverLetter::factory()->for($analysis)->create();

        $this->patch(route('analyses.cover-letter.update', $analysis), ['content' => "Dear Team,\n\nUnique edited marker for this test"])
            ->assertRedirect(route('analyses.cover-letter.show', $analysis))
            ->assertSessionHas('status', 'Cover letter updated.');

        $pdf = $this->get(route('analyses.cover-letter.download', [$analysis, 'pdf']));
        $pdf->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="backend-engineer-at-acme-cover-letter.pdf"');
        $this->assertStringContainsString('Unique edited marker for this test', (new PdfParser)->parseContent($pdf->getContent())->getText());

        $docx = $this->get(route('analyses.cover-letter.download', [$analysis, 'docx']));
        $docx->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $path = tempnam(sys_get_temp_dir(), 'docx');
        file_put_contents($path, $docx->getContent());
        $zip = new ZipArchive;
        $zip->open($path);
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        unlink($path);
        $this->assertStringContainsString('Unique edited marker for this test', $xml);
    }

    public function test_update_rejects_empty_content(): void
    {
        $analysis = Analysis::factory()->create();
        CoverLetter::factory()->for($analysis)->create(['content' => 'Keep me']);

        $this->patch(route('analyses.cover-letter.update', $analysis), ['content' => ''])
            ->assertSessionHasErrors('content');

        $this->assertSame('Keep me', CoverLetter::sole()->content);
    }

    public function test_revise_sends_the_unsaved_letter_and_request_to_the_llm_and_replaces_the_letter(): void
    {
        $resume = Resume::factory()->create(['extracted_text' => 'UNIQUE-RESUME-MARKER']);
        LlmSetting::factory()->create();
        $analysis = Analysis::factory()->create(['job_text' => 'UNIQUE-JOB-MARKER']);
        CoverLetter::factory()->for($analysis)->for($resume)->create(['content' => 'OLD-SAVED-VERSION']);
        $this->fakeAnthropic('  Revised letter.  ');

        $this->post(route('analyses.cover-letter.revise', $analysis), [
            'content' => 'UNSAVED-LETTER',
            'instructions' => 'Make it shorter',
        ])
            ->assertRedirect(route('analyses.cover-letter.show', $analysis))
            ->assertSessionHas('status', 'Cover letter revised.');

        Http::assertSent(function (Request $request): bool {
            $prompt = $request['messages'][0]['content'];

            return str_contains($prompt, 'UNIQUE-RESUME-MARKER')
                && str_contains($prompt, 'UNIQUE-JOB-MARKER')
                && str_contains($prompt, 'UNSAVED-LETTER')
                && ! str_contains($prompt, 'OLD-SAVED-VERSION')
                && str_contains($prompt, 'Make it shorter');
        });
        $this->assertSame('Revised letter.', CoverLetter::sole()->content);
    }

    public function test_revise_uses_the_saved_letter_when_no_content_is_sent(): void
    {
        Resume::factory()->create();
        LlmSetting::factory()->create();
        $analysis = Analysis::factory()->create();
        CoverLetter::factory()->for($analysis)->create(['content' => 'UNIQUE-SAVED-LETTER']);
        $this->fakeAnthropic('Revised letter.');

        $this->post(route('analyses.cover-letter.revise', $analysis), ['content' => '', 'instructions' => 'Make it shorter'])
            ->assertSessionHasNoErrors();

        Http::assertSent(fn (Request $request): bool => str_contains($request['messages'][0]['content'], 'UNIQUE-SAVED-LETTER'));
    }

    public function test_revise_requires_instructions(): void
    {
        $analysis = Analysis::factory()->create();
        CoverLetter::factory()->for($analysis)->create();
        Http::preventStrayRequests();

        $this->post(route('analyses.cover-letter.revise', $analysis), ['instructions' => ''])
            ->assertSessionHasErrors(['instructions' => 'Describe the changes you want first.']);

        Http::assertNothingSent();
    }

    public function test_failed_revision_keeps_the_saved_letter_and_what_the_user_typed(): void
    {
        Resume::factory()->create();
        LlmSetting::factory()->create();
        $analysis = Analysis::factory()->create();
        CoverLetter::factory()->for($analysis)->create(['content' => 'Keep me']);
        Exceptions::fake();
        $this->fakeAnthropic('', 401);

        $this->post(route('analyses.cover-letter.revise', $analysis), [
            'content' => 'UNSAVED-LETTER',
            'instructions' => 'UNIQUE-INSTRUCTIONS',
        ])
            ->assertRedirect(route('analyses.cover-letter.show', $analysis).'#revise')
            ->assertSessionHasErrors('instructions');

        $this->assertSame('Keep me', CoverLetter::sole()->content);
        $this->get(route('analyses.cover-letter.show', $analysis))
            ->assertSee('UNSAVED-LETTER')
            ->assertSee('UNIQUE-INSTRUCTIONS');
    }

    public function test_revise_returns_404_when_no_cover_letter_exists_yet(): void
    {
        $analysis = Analysis::factory()->create();
        Http::preventStrayRequests();

        $this->post(route('analyses.cover-letter.revise', $analysis), ['instructions' => 'Make it shorter'])
            ->assertNotFound();
    }

    public function test_destroy_deletes_the_cover_letter(): void
    {
        $analysis = Analysis::factory()->create();
        CoverLetter::factory()->for($analysis)->create();

        $this->delete(route('analyses.cover-letter.destroy', $analysis))
            ->assertRedirect(route('analyses.show', $analysis));

        $this->assertDatabaseCount('cover_letters', 0);
    }
}
