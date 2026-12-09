<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Analysis;
use App\Models\LlmSetting;
use App\Models\Profile;
use App\Services\JobAnalysis\ProfileSchema;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SyncControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.sync.token' => 'secret-token']);
    }

    public function test_api_is_off_when_no_token_is_configured(): void
    {
        config(['services.sync.token' => null]);

        $this->getJson('/api/sync/profile')->assertNotFound();
    }

    public function test_requests_without_the_right_token_are_rejected(): void
    {
        $this->getJson('/api/sync/profile')->assertUnauthorized();
        $this->withToken('wrong')->getJson('/api/sync/profile')->assertUnauthorized();
    }

    public function test_profile_is_returned_with_its_timestamp(): void
    {
        Profile::factory()->create();

        $this->withToken('secret-token')->getJson('/api/sync/profile')
            ->assertOk()
            ->assertJsonStructure(['data' => ['experience', 'location', 'preferences'], 'updatedAt']);
    }

    public function test_profile_can_be_written_and_comes_back_normalised(): void
    {
        $payload = ProfileSchema::merge([
            'experience' => ['primaryStack' => ['Laravel']],
            'location' => ['country' => 'Nepal', 'workAuth' => [
                'onsiteLocal' => true,
                'onsiteLocalList' => ['Nepal'],
            ]],
        ]);

        $this->withToken('secret-token')->putJson('/api/sync/profile', $payload)
            ->assertOk()
            ->assertJsonPath('data.location.workAuth.onsiteLocal', true)
            ->assertJsonPath('data.location.workAuth.onsiteLocalList', ['Nepal'])
            ->assertJsonPath('data.experience.primaryStack', ['Laravel']);

        $this->assertSame('Nepal', Profile::sole()->data['location']['country']);
    }

    public function test_invalid_profile_is_rejected(): void
    {
        $payload = ProfileSchema::defaults();
        $payload['preferences']['workArrangement'] = ['teleport'];

        $this->withToken('secret-token')->putJson('/api/sync/profile', $payload)
            ->assertUnprocessable();
    }

    public function test_settings_never_expose_the_api_key(): void
    {
        LlmSetting::factory()->create(['api_key' => 'sk-SECRET-1234']);

        $response = $this->withToken('secret-token')->getJson('/api/sync/settings')->assertOk();

        $this->assertStringNotContainsString('SECRET', $response->getContent());
    }

    public function test_settings_update_ignores_the_api_key(): void
    {
        LlmSetting::factory()->create(['api_key' => 'sk-original']);

        $this->withToken('secret-token')->putJson('/api/sync/settings', [
            'provider' => 'gemini',
            'model' => 'gemini-flash-latest',
            'api_key' => 'sk-attempted-overwrite',
        ])->assertOk()->assertJsonPath('data.provider', 'gemini');

        $settings = LlmSetting::sole();
        $this->assertSame('gemini', $settings->provider);
        $this->assertSame('sk-original', $settings->api_key);
    }

    public function test_an_analysis_can_be_saved_from_the_extension(): void
    {
        Profile::factory()->create();

        $response = $this->withToken('secret-token')->postJson('/api/sync/analyses', [
            'source_url' => 'https://example.com/jobs/1',
            'job_text' => str_repeat('We need a Laravel developer. ', 20),
            'result' => [
                'verdict' => 'apply',
                'headline' => 'Fits.',
                'role' => 'Laravel Developer',
                'company' => 'Acme',
            ],
            'raw' => '{"verdict":"apply"}',
            'provider' => 'anthropic',
            'model' => 'claude-sonnet-5',
        ])->assertCreated()->assertJsonPath('created', true);

        $analysis = Analysis::sole();
        $this->assertSame('Laravel Developer at Acme', $analysis->job_title);
        $this->assertSame('apply', $analysis->verdict);
        $this->assertSame('https://example.com/jobs/1', $analysis->source_url);
        $this->assertSame(route('analyses.show', $analysis), $response->json('url'));
    }

    public function test_saving_the_same_page_again_updates_instead_of_duplicating(): void
    {
        $payload = [
            'source_url' => 'https://example.com/jobs/1',
            'job_text' => str_repeat('We need a Laravel developer. ', 20),
            'result' => ['verdict' => 'apply', 'headline' => 'Fits.'],
            'provider' => 'anthropic',
            'model' => 'claude-sonnet-5',
        ];

        $this->withToken('secret-token')->postJson('/api/sync/analyses', $payload)->assertCreated();
        $this->withToken('secret-token')
            ->postJson('/api/sync/analyses', [...$payload, 'result' => ['verdict' => 'skip']])
            ->assertOk()
            ->assertJsonPath('created', false);

        $this->assertSame('skip', Analysis::sole()->verdict);
    }

    public function test_saving_an_analysis_requires_the_posting_and_a_result(): void
    {
        $this->withToken('secret-token')->postJson('/api/sync/analyses', ['provider' => 'anthropic'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['job_text', 'result', 'model']);
    }
}
