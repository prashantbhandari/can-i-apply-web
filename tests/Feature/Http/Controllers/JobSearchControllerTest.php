<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Analysis;
use App\Models\JobCandidate;
use App\Models\LlmSetting;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JobSearchControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
        Http::preventStrayRequests();
    }

    /**
     * @param  list<array<string, mixed>>  $remotive
     * @param  array<string, mixed>  $extra
     */
    private function fakeSources(array $remotive, array $extra = []): void
    {
        Http::fake($extra + [
            'remotive.com/*' => Http::response(['jobs' => $remotive]),
            'remoteok.com/*' => Http::response([['legal' => 'terms']]),
            'jobicy.com/*' => Http::response(['jobs' => []]),
            'www.arbeitnow.com/*' => Http::response(['data' => []]),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function job(string $title, string $url): array
    {
        return ['title' => $title, 'url' => $url, 'company_name' => 'Acme', 'candidate_required_location' => 'Worldwide', 'description' => '<p>Build APIs.</p>'];
    }

    private function fakeVerdict(string $verdict): void
    {
        LlmSetting::factory()->create();
        Profile::factory()->create();
        Http::fake(['api.anthropic.com/*' => Http::response(['content' => [['type' => 'text', 'text' => json_encode(['verdict' => $verdict, 'headline' => 'Because.'])]]])]);
    }

    public function test_search_keeps_only_unseen_postings_that_match_a_target_role(): void
    {
        Profile::factory()->create();
        Analysis::factory()->create(['source_url' => 'https://jobs.test/analysed']);
        $this->fakeSources([
            $this->job('Senior Back-end Developer', 'https://jobs.test/1'),
            $this->job('Sales Manager', 'https://jobs.test/2'),
            $this->job('Backend Engineer', 'https://jobs.test/analysed'),
        ]);

        $this->post(route('job-search.store'))->assertRedirect(route('job-search.index'));
        $this->post(route('job-search.store'));

        $this->assertSame(['https://jobs.test/1'], JobCandidate::pluck('url')->all());
        $this->assertSame('Build APIs.', JobCandidate::sole()->description);
    }

    public function test_search_reads_career_pages_and_reports_sources_that_fail(): void
    {
        Profile::factory()->create();
        auth()->user()->forceFill(['career_pages' => ['https://jobs.lever.co/acme']])->save();
        $this->fakeSources([], [
            'api.lever.co/*' => Http::response([['text' => 'Backend Engineer', 'hostedUrl' => 'https://jobs.lever.co/acme/1', 'descriptionPlain' => 'Build APIs.']]),
            'remotive.com/*' => Http::response('', 500),
        ]);

        $this->post(route('job-search.store'))->assertSessionHas('warning', 'Could not reach: Remotive.');

        $this->assertSame('Acme careers', JobCandidate::sole()->source);
    }

    public function test_search_needs_a_target_role(): void
    {
        $this->post(route('job-search.store'))->assertRedirect(route('profile.edit'));
    }

    public function test_an_apply_verdict_is_saved_to_history(): void
    {
        $this->fakeVerdict('apply');
        $candidate = JobCandidate::factory()->create();

        $this->postJson(route('job-search.analyse', $candidate))->assertOk()->assertJson(['verdict' => 'apply']);

        $analysis = Analysis::sole();
        $this->assertSame($candidate->url, $analysis->source_url);
        $this->assertStringContainsString('Location: Worldwide', $analysis->job_text);
        $this->assertSame($analysis->id, $candidate->fresh()->analysis_id);
        $this->assertSame(JobCandidate::SAVED, $candidate->fresh()->status);
    }

    public function test_other_verdicts_are_remembered_but_not_saved_and_not_analysed_twice(): void
    {
        $this->fakeVerdict('skip');
        $candidate = JobCandidate::factory()->create();

        $this->postJson(route('job-search.analyse', $candidate));
        $this->postJson(route('job-search.analyse', $candidate))->assertJson(['verdict' => 'skip']);

        $this->assertDatabaseCount('analyses', 0);
        $this->assertSame('Because.', $candidate->fresh()->reason);
        Http::assertSentCount(1);
    }

    public function test_a_failed_analysis_leaves_the_posting_pending(): void
    {
        Exceptions::fake();
        LlmSetting::factory()->create();
        Profile::factory()->create();
        Http::fake(['api.anthropic.com/*' => Http::response('', 500)]);
        $candidate = JobCandidate::factory()->create();

        $this->postJson(route('job-search.analyse', $candidate))->assertStatus(502);

        $this->assertSame(JobCandidate::NEW, $candidate->fresh()->status);
    }

    public function test_the_page_lists_pending_and_checked_postings(): void
    {
        JobCandidate::factory()->create(['title' => 'Pending Role']);
        JobCandidate::factory()->create(['title' => 'Checked Role', 'status' => JobCandidate::REJECTED, 'verdict' => 'skip']);

        $this->get(route('job-search.index'))->assertOk()->assertSee('Pending Role')->assertSee('Checked Role');
    }

    public function test_another_users_posting_cannot_be_analysed(): void
    {
        $candidate = JobCandidate::factory()->for(User::factory())->create();

        $this->postJson(route('job-search.analyse', $candidate))->assertNotFound();
    }

    public function test_career_pages_are_saved(): void
    {
        $this->put(route('job-search.career-pages.update'), ['career_pages' => "https://jobs.ashbyhq.com/acme\nboards.greenhouse.io/other\n"])
            ->assertSessionHasNoErrors();

        $this->assertSame(['https://jobs.ashbyhq.com/acme', 'boards.greenhouse.io/other'], auth()->user()->fresh()->career_pages);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unsupportedPages(): array
    {
        return [
            'other site' => ['https://example.com/careers'],
            'internal address' => ['http://localhost:8080/admin'],
            'path traversal' => ['https://jobs.lever.co/..'],
        ];
    }

    #[DataProvider('unsupportedPages')]
    public function test_unsupported_career_pages_are_rejected(string $url): void
    {
        $this->put(route('job-search.career-pages.update'), ['career_pages' => $url])
            ->assertSessionHasErrors('career_pages.0');
    }
}
