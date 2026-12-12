<?php

namespace Database\Factories;

use App\Models\LlmSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Auth;

/**
 * @extends Factory<LlmSetting>
 */
class LlmSettingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => Auth::id() ?? User::factory(),
            'provider' => 'anthropic',
            'api_key' => 'sk-test-'.fake()->bothify('????????????'),
            'model' => 'claude-sonnet-5',
            'preset' => 'openai',
            'base_url' => 'https://api.openai.com/v1',
        ];
    }

    public function withoutKey(): static
    {
        return $this->state(fn (): array => ['api_key' => null]);
    }

    public function gemini(): static
    {
        return $this->state(fn (): array => ['provider' => 'gemini', 'model' => 'gemini-flash-latest']);
    }

    public function openAiCompatible(): static
    {
        return $this->state(fn (): array => [
            'provider' => 'openai-compatible',
            'model' => 'gpt-5',
            'preset' => 'openai',
            'base_url' => 'https://api.openai.com/v1',
        ]);
    }
}
