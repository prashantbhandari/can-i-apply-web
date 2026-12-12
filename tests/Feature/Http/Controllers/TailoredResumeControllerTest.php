<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Analysis;
use App\Models\AtsScore;
use App\Models\LlmSetting;
use App\Models\Resume;
use App\Models\TailoredResume;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Smalot\PdfParser\Parser as PdfParser;
use Tests\TestCase;
use ZipArchive;

class TailoredResumeControllerTest extends TestCase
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
    private function structuredReply(array $overrides = []): array
    {
        return array_replace_recursive([
            'contact' => ['name' => 'Jane Doe', 'title' => 'Senior PHP Developer', 'email' => null, 'phone' => null, 'location' => null, 'links' => []],
            'summary' => 'Tailored summary emphasising Laravel.',
            'experience' => [[
                'title' => 'Backend Engineer', 'company' => 'Acme Co', 'location' => null,
                'startDate' => '2019', 'endDate' => '2024', 'bullets' => ['Built REST APIs in Laravel.'],
            ]],
            'education' => [],
            'skills' => [['category' => null, 'items' => ['PHP', 'Laravel']]],
            'otherSections' => [],
            'sectionOrder' => ['summary', 'experience', 'skills'],
        ], $overrides);
    }

    private function fakeAnthropic(string $reply, int $status = 200): void
    {
        Http::preventStrayRequests();
        Http::fake([self::ANTHROPIC_URL => Http::response(['content' => [['type' => 'text', 'text' => $reply]]], $status)]);
    }

    public function test_generates_a_tailored_resume_and_redirects_to_it(): void
    {
        $resume = Resume::factory()->create(['extracted_text' => 'Senior PHP Developer with 7 years of Laravel experience.']);
        LlmSetting::factory()->create();
        $analysis = Analysis::factory()->create();
        $this->fakeAnthropic(json_encode($this->structuredReply()));

        $response = $this->post(route('analyses.tailored-resume.store', $analysis));

        $response->assertRedirect(route('analyses.tailored-resume.show', $analysis));

        $tailored = TailoredResume::sole();
        $this->assertSame($analysis->id, $tailored->analysis_id);
        $this->assertSame($resume->id, $tailored->resume_id);
        $this->assertStringContainsString('Tailored summary emphasising Laravel.', $tailored->content);
        $this->assertStringContainsString('Backend Engineer — Acme Co', $tailored->content);
        $this->assertSame('Jane Doe', $tailored->sections['contact']['name']);
        $this->assertNull($tailored->parse_error);
        $this->assertSame('anthropic', $tailored->provider);
        $this->assertSame('claude-sonnet-5', $tailored->model);
    }

    public function test_sends_the_resume_text_and_the_job_posting_to_the_llm(): void
    {
        Resume::factory()->create(['extracted_text' => 'UNIQUE-RESUME-MARKER seven years of experience']);
        LlmSetting::factory()->create();
        $analysis = Analysis::factory()->create(['job_text' => 'UNIQUE-JOB-MARKER we need a senior developer']);
        $this->fakeAnthropic(json_encode($this->structuredReply()));

        $this->post(route('analyses.tailored-resume.store', $analysis));

        Http::assertSent(function (Request $request): bool {
            $prompt = $request['messages'][0]['content'];

            return str_contains($prompt, 'UNIQUE-RESUME-MARKER') && str_contains($prompt, 'UNIQUE-JOB-MARKER');
        });
    }

    public function test_asks_the_openai_compatible_provider_for_json_mode(): void
    {
        Resume::factory()->create();
        LlmSetting::factory()->openAiCompatible()->create();
        $analysis = Analysis::factory()->create();
        Http::preventStrayRequests();
        Http::fake(['api.openai.com/*' => Http::response(['choices' => [['message' => ['content' => json_encode($this->structuredReply())]]]])]);

        $this->post(route('analyses.tailored-resume.store', $analysis));

        Http::assertSent(fn (Request $request): bool => $request['response_format'] === ['type' => 'json_object']);
    }

    public function test_regenerating_replaces_the_existing_tailored_resume(): void
    {
        Resume::factory()->create();
        LlmSetting::factory()->create();
        $analysis = Analysis::factory()->create();
        Http::preventStrayRequests();
        Http::fake([self::ANTHROPIC_URL => Http::sequence()
            ->push(['content' => [['type' => 'text', 'text' => json_encode($this->structuredReply(['summary' => 'First version.']))]]])
            ->push(['content' => [['type' => 'text', 'text' => json_encode($this->structuredReply(['summary' => 'Second, regenerated version.']))]]])]);

        $this->post(route('analyses.tailored-resume.store', $analysis));
        $this->post(route('analyses.tailored-resume.store', $analysis));

        $this->assertDatabaseCount('tailored_resumes', 1);
        $this->assertStringContainsString('Second, regenerated version.', TailoredResume::sole()->content);
    }

    public function test_redirects_to_profile_when_no_resume_has_been_uploaded(): void
    {
        LlmSetting::factory()->create();
        $analysis = Analysis::factory()->create();
        Http::preventStrayRequests();

        $this->post(route('analyses.tailored-resume.store', $analysis))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('warning', 'Upload a resume before generating a tailored version.');

        Http::assertNothingSent();
        $this->assertDatabaseCount('tailored_resumes', 0);
    }

    public function test_redirects_to_settings_when_no_api_key_is_saved(): void
    {
        Resume::factory()->create();
        LlmSetting::factory()->withoutKey()->create();
        $analysis = Analysis::factory()->create();
        Http::preventStrayRequests();

        $this->post(route('analyses.tailored-resume.store', $analysis))
            ->assertRedirect(route('settings.edit'))
            ->assertSessionHas('warning', 'No API key set. Add one in Settings before analysing a posting.');

        Http::assertNothingSent();
        $this->assertDatabaseCount('tailored_resumes', 0);
    }

    public function test_provider_error_sends_the_user_back_to_the_analysis_with_nothing_saved(): void
    {
        Resume::factory()->create();
        LlmSetting::factory()->create();
        $analysis = Analysis::factory()->create();
        Exceptions::fake();
        Http::preventStrayRequests();
        Http::fake([self::ANTHROPIC_URL => Http::response(['error' => ['message' => 'invalid x-api-key']], 401)]);

        $this->post(route('analyses.tailored-resume.store', $analysis))
            ->assertRedirect(route('analyses.show', $analysis))
            ->assertSessionHasErrors('tailored_resume');

        $this->assertDatabaseCount('tailored_resumes', 0);
    }

    public function test_a_reply_that_is_not_json_is_saved_with_a_fallback_plain_text_content(): void
    {
        Resume::factory()->create();
        LlmSetting::factory()->create();
        $analysis = Analysis::factory()->create();
        $this->fakeAnthropic('Sorry, I cannot help with that.');

        $this->post(route('analyses.tailored-resume.store', $analysis));

        $tailored = TailoredResume::sole();
        $this->assertNull($tailored->sections);
        $this->assertSame('Sorry, I cannot help with that.', $tailored->content);
        $this->assertSame('Sorry, I cannot help with that.', $tailored->raw);
        $this->assertSame('The model did not return valid JSON.', $tailored->parse_error);
    }

    public function test_show_returns_404_when_no_tailored_resume_exists_yet(): void
    {
        $analysis = Analysis::factory()->create();

        $this->get(route('analyses.tailored-resume.show', $analysis))->assertNotFound();
    }

    public function test_show_displays_the_generated_content(): void
    {
        $analysis = Analysis::factory()->create();
        TailoredResume::factory()->for($analysis)->create(['content' => 'UNIQUE-TAILORED-CONTENT']);

        $this->get(route('analyses.tailored-resume.show', $analysis))
            ->assertOk()
            ->assertSee('UNIQUE-TAILORED-CONTENT');
    }

    public function test_show_offers_the_ats_score_button(): void
    {
        $analysis = Analysis::factory()->create();
        TailoredResume::factory()->for($analysis)->create();

        $this->get(route('analyses.tailored-resume.show', $analysis))
            ->assertOk()
            ->assertSee(route('analyses.tailored-resume.ats-score.store', $analysis), false);
    }

    public function test_show_does_not_render_ats_score_section_when_none_exists_yet(): void
    {
        $analysis = Analysis::factory()->create();
        TailoredResume::factory()->for($analysis)->create();

        $this->get(route('analyses.tailored-resume.show', $analysis))
            ->assertOk()
            ->assertSee('Analyse ATS score')
            ->assertDontSee('Recalculate ATS score');
    }

    public function test_show_displays_an_existing_ats_score_breakdown(): void
    {
        $analysis = Analysis::factory()->create();
        $tailored = TailoredResume::factory()->for($analysis)->create();
        AtsScore::factory()->for($tailored)->create([
            'score' => 91,
            'breakdown' => [
                'score' => 91,
                'summary' => 'UNIQUE-ATS-SUMMARY',
                'matched_keywords' => [['keyword' => '<script>alert(1)</script>', 'evidence' => 'evidence text']],
                'missing_keywords' => [],
                'section_checks' => [],
                'formatting_issues' => [],
                'suggestions' => [],
            ],
        ]);

        $response = $this->get(route('analyses.tailored-resume.show', $analysis));

        $response->assertOk()
            ->assertSee('91 / 100')
            ->assertSee('UNIQUE-ATS-SUMMARY')
            ->assertSee('Recalculate ATS score')
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_show_offers_word_and_pdf_downloads_when_structured_data_is_available(): void
    {
        $analysis = Analysis::factory()->create();
        TailoredResume::factory()->for($analysis)->create();

        $this->get(route('analyses.tailored-resume.show', $analysis))
            ->assertOk()
            ->assertSee(route('analyses.tailored-resume.download', [$analysis, 'docx']), false)
            ->assertSee(route('analyses.tailored-resume.download', [$analysis, 'pdf']), false);
    }

    public function test_show_hides_word_and_pdf_downloads_when_the_reply_could_not_be_parsed(): void
    {
        $analysis = Analysis::factory()->create();
        TailoredResume::factory()->unparsed()->for($analysis)->create();

        $this->get(route('analyses.tailored-resume.show', $analysis))
            ->assertOk()
            ->assertDontSee(route('analyses.tailored-resume.download', [$analysis, 'docx']), false)
            ->assertDontSee(route('analyses.tailored-resume.download', [$analysis, 'pdf']), false);
    }

    public function test_download_txt_returns_the_content_as_a_text_attachment(): void
    {
        $analysis = Analysis::factory()->create(['job_title' => 'Backend Engineer at Acme']);
        TailoredResume::factory()->for($analysis)->create(['content' => 'UNIQUE-TAILORED-CONTENT']);

        $response = $this->get(route('analyses.tailored-resume.download', [$analysis, 'txt']));

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=utf-8')
            ->assertHeader('Content-Disposition', 'attachment; filename="backend-engineer-at-acme.txt"')
            ->assertSeeText('UNIQUE-TAILORED-CONTENT');
    }

    public function test_download_txt_still_works_when_the_reply_could_not_be_parsed(): void
    {
        $analysis = Analysis::factory()->create();
        TailoredResume::factory()->unparsed()->for($analysis)->create();

        $this->get(route('analyses.tailored-resume.download', [$analysis, 'txt']))->assertOk();
    }

    public function test_download_returns_404_when_no_tailored_resume_exists_yet(): void
    {
        $analysis = Analysis::factory()->create();

        $this->get(route('analyses.tailored-resume.download', [$analysis, 'txt']))->assertNotFound();
    }

    public function test_download_docx_returns_a_word_document(): void
    {
        $analysis = Analysis::factory()->create(['job_title' => 'Backend Engineer at Acme']);
        TailoredResume::factory()->for($analysis)->create();

        $response = $this->get(route('analyses.tailored-resume.download', [$analysis, 'docx']));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')
            ->assertHeader('Content-Disposition', 'attachment; filename="backend-engineer-at-acme.docx"');
        $this->assertStringStartsWith("PK\x03\x04", $response->getContent());
    }

    public function test_download_pdf_returns_a_pdf_document(): void
    {
        $analysis = Analysis::factory()->create(['job_title' => 'Backend Engineer at Acme']);
        TailoredResume::factory()->for($analysis)->create();

        $response = $this->get(route('analyses.tailored-resume.download', [$analysis, 'pdf']));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="backend-engineer-at-acme.pdf"');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_download_docx_redirects_with_a_warning_when_the_reply_could_not_be_parsed(): void
    {
        $analysis = Analysis::factory()->create();
        TailoredResume::factory()->unparsed()->for($analysis)->create();

        $this->get(route('analyses.tailored-resume.download', [$analysis, 'docx']))
            ->assertRedirect(route('analyses.tailored-resume.show', $analysis))
            ->assertSessionHas('warning', 'Regenerate this tailored resume to enable Word and PDF downloads.');
    }

    public function test_download_pdf_redirects_with_a_warning_when_the_reply_could_not_be_parsed(): void
    {
        $analysis = Analysis::factory()->create();
        TailoredResume::factory()->unparsed()->for($analysis)->create();

        $this->get(route('analyses.tailored-resume.download', [$analysis, 'pdf']))
            ->assertRedirect(route('analyses.tailored-resume.show', $analysis))
            ->assertSessionHas('warning', 'Regenerate this tailored resume to enable Word and PDF downloads.');
    }

    public function test_show_renders_an_editable_textarea(): void
    {
        $analysis = Analysis::factory()->create();
        TailoredResume::factory()->for($analysis)->create();

        $this->get(route('analyses.tailored-resume.show', $analysis))
            ->assertOk()
            ->assertDontSee('readonly', false)
            ->assertSee('name="content"', false);
    }

    public function test_update_saves_edited_content_and_it_is_reflected_in_every_download_format(): void
    {
        $analysis = Analysis::factory()->create();
        TailoredResume::factory()->for($analysis)->create();

        $text = <<<'TEXT'
            Jane Doe

            SUMMARY
            Unique edited marker for this test

            EXPERIENCE
            Backend Engineer — Acme Co (2019 – 2024)
            - Built REST APIs in Laravel.
            TEXT;

        $response = $this->patch(route('analyses.tailored-resume.update', $analysis), ['content' => $text]);

        $response->assertRedirect(route('analyses.tailored-resume.show', $analysis))
            ->assertSessionHas('status', 'Tailored resume updated.');

        $this->get(route('analyses.tailored-resume.download', [$analysis, 'txt']))
            ->assertOk()
            ->assertSeeText('Unique edited marker for this test');

        $docx = $this->get(route('analyses.tailored-resume.download', [$analysis, 'docx']));
        $path = tempnam(sys_get_temp_dir(), 'docx');
        file_put_contents($path, $docx->getContent());
        $zip = new ZipArchive;
        $zip->open($path);
        $documentXml = $zip->getFromName('word/document.xml');
        $zip->close();
        unlink($path);
        $this->assertStringContainsString('Unique edited marker for this test', $documentXml);

        $pdf = $this->get(route('analyses.tailored-resume.download', [$analysis, 'pdf']));
        $pdfText = (new PdfParser)->parseContent($pdf->getContent())->getText();
        $this->assertStringContainsString('Unique edited marker for this test', $pdfText);
    }

    public function test_update_on_an_unparsed_tailored_resume_produces_usable_sections(): void
    {
        $analysis = Analysis::factory()->create();
        TailoredResume::factory()->unparsed()->for($analysis)->create();

        $text = <<<'TEXT'
            Jane Doe

            SUMMARY
            A hand-typed summary.
            TEXT;

        $this->patch(route('analyses.tailored-resume.update', $analysis), ['content' => $text]);

        $tailored = TailoredResume::sole();
        $this->assertNotNull($tailored->sections);
        $this->assertNull($tailored->parse_error);

        $this->get(route('analyses.tailored-resume.download', [$analysis, 'docx']))->assertOk();
        $this->get(route('analyses.tailored-resume.download', [$analysis, 'pdf']))->assertOk();
    }

    public function test_update_with_unrecognizable_text_falls_back_to_plain_content_without_crashing(): void
    {
        $analysis = Analysis::factory()->create();
        TailoredResume::factory()->for($analysis)->create();

        // A lone, marker-shaped heading with nothing under it: valid,
        // non-empty input that the parser still can't turn into anything
        // usable (no contact info, no section content).
        $text = 'RANDOM HEADING WITH NO BODY';

        $response = $this->patch(route('analyses.tailored-resume.update', $analysis), ['content' => $text]);
        $response->assertRedirect(route('analyses.tailored-resume.show', $analysis));

        $tailored = TailoredResume::sole();
        $this->assertNull($tailored->sections);
        $this->assertSame($text, $tailored->content);
        $this->assertNotNull($tailored->parse_error);

        $this->get(route('analyses.tailored-resume.download', [$analysis, 'docx']))
            ->assertRedirect(route('analyses.tailored-resume.show', $analysis))
            ->assertSessionHas('warning', 'Regenerate this tailored resume to enable Word and PDF downloads.');
    }

    public function test_update_requires_non_empty_content(): void
    {
        $analysis = Analysis::factory()->create();
        TailoredResume::factory()->for($analysis)->create();

        $this->patch(route('analyses.tailored-resume.update', $analysis), ['content' => ''])
            ->assertSessionHasErrors('content');
    }

    public function test_update_returns_404_when_no_tailored_resume_exists_yet(): void
    {
        $analysis = Analysis::factory()->create();

        $this->patch(route('analyses.tailored-resume.update', $analysis), ['content' => 'Something'])
            ->assertNotFound();
    }

    public function test_destroy_deletes_the_tailored_resume(): void
    {
        $analysis = Analysis::factory()->create();
        $tailored = TailoredResume::factory()->for($analysis)->create();

        $this->delete(route('analyses.tailored-resume.destroy', $analysis))
            ->assertRedirect(route('analyses.show', $analysis))
            ->assertSessionHas('status', 'Tailored resume deleted.');

        $this->assertModelMissing($tailored);
    }

    public function test_index_highlights_the_tailor_button_for_a_strong_apply_match(): void
    {
        Analysis::factory()->create(['job_title' => 'Strong match role', 'verdict' => 'apply']);

        $this->get(route('analyses.index'))
            ->assertOk()
            ->assertSee('btn-highlight-sm', false);
    }

    public function test_index_does_not_highlight_the_tailor_button_for_a_weaker_match(): void
    {
        Analysis::factory()->skip()->create(['job_title' => 'Weak match role']);

        $this->get(route('analyses.index'))
            ->assertOk()
            ->assertDontSee('btn-highlight-sm', false);
    }

    public function test_index_links_to_the_tailored_resume_once_it_exists(): void
    {
        $analysis = Analysis::factory()->create(['verdict' => 'apply']);
        TailoredResume::factory()->for($analysis)->create();

        $this->get(route('analyses.index'))
            ->assertOk()
            ->assertSee(route('analyses.tailored-resume.show', $analysis), false);
    }
}
