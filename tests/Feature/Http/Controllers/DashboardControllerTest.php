<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Analysis;
use App\Models\LlmSetting;
use App\Models\Profile;
use App\Models\Resume;
use App\Models\TailoredResume;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_shows_verdict_counts_and_the_total(): void
    {
        Analysis::factory()->count(2)->create(['verdict' => 'apply']);
        Analysis::factory()->skip()->create();
        Analysis::factory()->unparsed()->create();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('totalAnalyses', 4)
            ->assertViewHas('verdictCounts', ['apply' => 2, 'caution' => 0, 'skip' => 1]);
    }

    public function test_shows_the_five_most_recent_analyses_newest_first(): void
    {
        Analysis::factory()->create(['job_title' => 'Oldest role']);
        Analysis::factory()->count(4)->create();
        $newest = Analysis::factory()->create(['job_title' => 'Newest role']);

        $response = $this->get(route('dashboard'))->assertOk();

        $recent = $response->viewData('recentAnalyses');
        $this->assertCount(5, $recent);
        $this->assertSame($newest->id, $recent->first()->id);
        $this->assertSame('Oldest role', Analysis::query()->oldest('id')->first()->job_title);
        $response->assertDontSee('Oldest role');
    }

    public function test_shows_an_empty_state_when_there_is_no_history_yet(): void
    {
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Nothing here yet.')
            ->assertSee('Analyze your first posting.');
    }

    public function test_shows_setup_as_incomplete_when_nothing_is_configured(): void
    {
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('% complete')
            ->assertSee('Not uploaded')
            ->assertSee('No API key');
    }

    public function test_shows_setup_as_ready_once_profile_resume_and_llm_are_configured(): void
    {
        Profile::factory()->create();
        Resume::factory()->create();
        LlmSetting::factory()->gemini()->create();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ready')
            ->assertSee('Uploaded')
            ->assertSee('Gemini');
    }

    public function test_shows_a_resume_that_has_not_been_parsed_yet(): void
    {
        Resume::factory()->unparsed()->create();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Needs parsing');
    }

    public function test_shows_the_tailored_resume_count(): void
    {
        TailoredResume::factory()->count(2)->create();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('tailoredResumeCount', 2);
    }

    public function test_links_to_a_new_analysis_and_to_the_full_history(): void
    {
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('analyses.create'), false)
            ->assertSee(route('analyses.index'), false);
    }
}
