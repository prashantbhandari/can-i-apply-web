<?php

namespace Tests\Feature;

use App\Models\Analysis;
use App\Models\CoverLetter;
use App\Models\LlmSetting;
use App\Models\TailoredResume;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DataOwnershipTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @return array<string, array{string, string, array<string, string>}>
     */
    public static function analysisRoutes(): array
    {
        $routes = [
            ['get', 'analyses.show', []],
            ['delete', 'analyses.destroy', []],
            ['post', 'analyses.reanalyse', []],
            ['patch', 'analyses.title.update', []],
            ['post', 'analyses.tailored-resume.store', []],
            ['get', 'analyses.tailored-resume.show', []],
            ['patch', 'analyses.tailored-resume.update', []],
            ['get', 'analyses.tailored-resume.download', ['format' => 'txt']],
            ['delete', 'analyses.tailored-resume.destroy', []],
            ['post', 'analyses.tailored-resume.ats-score.store', []],
            ['delete', 'analyses.tailored-resume.ats-score.destroy', []],
            ['post', 'analyses.cover-letter.store', []],
            ['get', 'analyses.cover-letter.show', []],
            ['patch', 'analyses.cover-letter.update', []],
            ['post', 'analyses.cover-letter.revise', []],
            ['get', 'analyses.cover-letter.download', ['format' => 'txt']],
            ['delete', 'analyses.cover-letter.destroy', []],
        ];

        return array_combine(array_column($routes, 1), $routes);
    }

    /**
     * @param  array<string, string>  $parameters
     */
    #[DataProvider('analysisRoutes')]
    public function test_another_users_analysis_is_not_found(string $method, string $route, array $parameters): void
    {
        $analysis = Analysis::factory()->create();
        TailoredResume::factory()->for($analysis)->create();
        CoverLetter::factory()->for($analysis)->create();

        $this->actingAs(User::factory()->create())
            ->{$method}(route($route, ['analysis' => $analysis->id, ...$parameters]))
            ->assertNotFound();

        $this->assertDatabaseCount('analyses', 1);
        $this->assertDatabaseCount('tailored_resumes', 1);
        $this->assertDatabaseCount('cover_letters', 1);
    }

    public function test_history_and_dashboard_only_count_your_own_work(): void
    {
        TailoredResume::factory()->for(Analysis::factory()->create(['job_title' => 'Somebody Elses Job']))->create();
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('analyses.index'))->assertDontSee('Somebody Elses Job');
        $this->actingAs($user)->get(route('dashboard'))
            ->assertDontSee('Somebody Elses Job')
            ->assertViewHas('totalAnalyses', 0)
            ->assertViewHas('tailoredResumeCount', 0)
            ->assertViewHas('resume', null);
    }

    public function test_each_user_gets_their_own_settings_and_profile(): void
    {
        LlmSetting::factory()->create(['api_key' => 'sk-someone-else-9999']);

        $this->actingAs(User::factory()->create())->get(route('settings.edit'))
            ->assertOk()
            ->assertDontSee('9999');

        $this->assertDatabaseCount('llm_settings', 2);
    }

    public function test_a_generated_token_links_the_extension_to_its_owner(): void
    {
        $user = User::factory()->create();

        $token = $this->actingAs($user)->post(route('settings.sync-token.store'))
            ->assertRedirect(route('settings.edit'))
            ->getSession()->get('syncToken');

        $this->app['auth']->forgetGuards();

        $this->withToken($token)->postJson('/api/sync/analyses', [
            'job_text' => 'We need a Laravel developer.',
            'result' => ['verdict' => 'apply'],
            'provider' => 'anthropic',
            'model' => 'claude-sonnet-5',
        ])->assertCreated();

        $this->assertDatabaseHas('analyses', ['user_id' => $user->id]);
    }

    public function test_a_new_token_is_shown_with_a_copy_button(): void
    {
        $this->actingAs(User::factory()->create())
            ->followingRedirects()
            ->post(route('settings.sync-token.store'))
            ->assertSee('data-copy="#sync-token"', false);
    }

    public function test_a_revoked_token_stops_working(): void
    {
        $user = User::factory()->create(['sync_token' => hash('sha256', 'old-token')]);

        $this->actingAs($user)->delete(route('settings.sync-token.destroy'));
        $this->app['auth']->forgetGuards();

        $this->withToken('old-token')->getJson('/api/sync/profile')->assertUnauthorized();
    }
}
