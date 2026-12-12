<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\LlmSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LlmSettingsControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_edit_shows_defaults_on_first_visit(): void
    {
        $this->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('value="claude-sonnet-5"', false)
            ->assertSee('any placeholder value works');

        $this->assertSame('anthropic', LlmSetting::sole()->provider);
    }

    public function test_edit_shows_only_the_end_of_a_saved_key(): void
    {
        LlmSetting::factory()->create(['api_key' => 'sk-ant-SECRET-VALUE-1234']);

        $response = $this->get(route('settings.edit'))->assertOk();

        $response->assertSee('••••••••1234')
            ->assertDontSee('sk-ant-SECRET-VALUE-1234')
            ->assertDontSee('SECRET-VALUE');
    }

    public function test_update_saves_the_settings_with_the_key_encrypted_at_rest(): void
    {
        $this->put(route('settings.update'), [
            'provider' => 'gemini',
            'api_key' => 'gem-secret-key',
            'model' => 'gemini-2.5-pro',
        ])->assertRedirect(route('settings.edit'))
            ->assertSessionHas('status', 'Settings saved.');

        $settings = LlmSetting::sole();
        $this->assertSame('gemini', $settings->provider);
        $this->assertSame('gemini-2.5-pro', $settings->model);
        $this->assertSame('gem-secret-key', $settings->api_key);
        $this->assertStringNotContainsString('gem-secret-key', DB::table('llm_settings')->value('api_key'));
    }

    public function test_a_blank_key_keeps_the_stored_one(): void
    {
        LlmSetting::factory()->create(['api_key' => 'keep-me', 'model' => 'old-model']);

        $this->put(route('settings.update'), ['provider' => 'anthropic', 'api_key' => '', 'model' => 'new-model']);

        $settings = LlmSetting::sole();
        $this->assertSame('keep-me', $settings->api_key);
        $this->assertSame('new-model', $settings->model);
    }

    public function test_a_new_key_replaces_the_stored_one(): void
    {
        LlmSetting::factory()->create(['api_key' => 'old-key']);

        $this->put(route('settings.update'), ['provider' => 'anthropic', 'api_key' => 'new-key', 'model' => 'claude-sonnet-5']);

        $this->assertSame('new-key', LlmSetting::sole()->api_key);
        $this->assertDatabaseCount('llm_settings', 1);
    }

    public function test_openai_compatible_settings_keep_their_preset_and_base_url(): void
    {
        $this->put(route('settings.update'), [
            'provider' => 'openai-compatible',
            'api_key' => 'k',
            'model' => 'llama3',
            'preset' => 'ollama',
            'base_url' => 'http://localhost:11434/v1',
        ])->assertSessionHasNoErrors();

        $settings = LlmSetting::sole();
        $this->assertSame('ollama', $settings->preset);
        $this->assertSame('http://localhost:11434/v1', $settings->base_url);
    }

    public function test_update_rejects_an_unknown_provider(): void
    {
        $this->put(route('settings.update'), ['provider' => 'skynet', 'model' => 'x'])
            ->assertSessionHasErrors('provider');
    }

    public function test_update_requires_a_model(): void
    {
        $this->put(route('settings.update'), ['provider' => 'anthropic', 'model' => ''])
            ->assertSessionHasErrors('model');
    }

    public function test_openai_compatible_requires_a_base_url(): void
    {
        $this->put(route('settings.update'), ['provider' => 'openai-compatible', 'model' => 'gpt-5', 'base_url' => ''])
            ->assertSessionHasErrors('base_url');
    }

    public function test_update_rejects_a_base_url_that_is_not_http(): void
    {
        $this->put(route('settings.update'), ['provider' => 'openai-compatible', 'model' => 'gpt-5', 'base_url' => 'file:///etc/passwd'])
            ->assertSessionHasErrors('base_url');
    }

    public function test_update_rejects_an_unknown_preset(): void
    {
        $this->put(route('settings.update'), ['provider' => 'openai-compatible', 'model' => 'gpt-5', 'base_url' => 'https://x.test/v1', 'preset' => 'nope'])
            ->assertSessionHasErrors('preset');
    }

    public function test_the_key_is_not_part_of_the_serialised_model(): void
    {
        $settings = LlmSetting::factory()->create(['api_key' => 'do-not-leak']);

        $this->assertArrayNotHasKey('api_key', $settings->toArray());
        $this->assertStringNotContainsString('do-not-leak', $settings->toJson());
    }

    public function test_test_connection_reports_the_models_reply(): void
    {
        LlmSetting::factory()->create(['api_key' => 'sk-live']);
        Http::preventStrayRequests();
        Http::fake(['api.anthropic.com/*' => Http::response(['content' => [['type' => 'text', 'text' => 'pong']]])]);

        $this->post(route('settings.test'))
            ->assertSessionHas('status', 'Connected. The model replied: pong');

        Http::assertSent(fn (Request $request): bool => $request->hasHeader('x-api-key', 'sk-live')
            && $request['messages'][0]['content'] === 'Reply with the single word: pong');
    }

    public function test_test_connection_does_not_ask_for_json_output(): void
    {
        LlmSetting::factory()->openAiCompatible()->create();
        Http::preventStrayRequests();
        Http::fake(['api.openai.com/*' => Http::response(['choices' => [['message' => ['content' => 'pong']]]])]);

        $this->post(route('settings.test'))->assertSessionHas('status');

        Http::assertSent(fn (Request $request): bool => ! isset($request['response_format']));
    }

    public function test_test_connection_needs_a_saved_key(): void
    {
        LlmSetting::factory()->withoutKey()->create();
        Http::preventStrayRequests();

        $this->post(route('settings.test'))
            ->assertSessionHas('warning', 'Save an API key first.');

        Http::assertNothingSent();
    }

    public function test_test_connection_reports_a_rejected_key(): void
    {
        LlmSetting::factory()->create();
        Http::preventStrayRequests();
        Http::fake(['api.anthropic.com/*' => Http::response(['error' => ['message' => 'invalid x-api-key']], 401)]);

        $this->post(route('settings.test'))
            ->assertSessionHas('warning', fn (string $message): bool => str_starts_with($message, 'Connection failed. HTTP 401')
                && str_contains($message, 'invalid x-api-key'));
    }

    public function test_test_connection_reports_an_unreachable_provider(): void
    {
        LlmSetting::factory()->create();
        Http::preventStrayRequests();
        Http::fake(['api.anthropic.com/*' => Http::failedConnection()]);

        $this->post(route('settings.test'))
            ->assertSessionHas('warning', fn (string $message): bool => str_starts_with($message, 'Connection failed. Could not reach the provider'));
    }
}
