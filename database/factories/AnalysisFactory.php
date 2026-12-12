<?php

namespace Database\Factories;

use App\Models\Analysis;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Auth;

/**
 * @extends Factory<Analysis>
 */
class AnalysisFactory extends Factory
{
    /**
     * A successful "apply" analysis.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => Auth::id() ?? User::factory(),
            'job_title' => fake()->jobTitle(),
            'job_text' => fake()->paragraphs(6, true),
            'verdict' => 'apply',
            'result' => [
                'verdict' => 'apply',
                'headline' => 'Remote worldwide role that fits your work authorization.',
                'role' => null,
                'company' => null,
                'posting_status' => 'active',
                'dealbreakers' => [],
                'timezone_note' => null,
                'notes' => [],
                'matches' => [],
                'gaps' => [],
            ],
            'raw' => null,
            'parse_error' => null,
            'provider' => 'anthropic',
            'model' => 'claude-sonnet-5',
            'profile_fingerprint' => sha1('profile'),
        ];
    }

    public function skip(): static
    {
        return $this->state(fn (array $attributes): array => [
            'verdict' => 'skip',
            'result' => [
                ...$attributes['result'],
                'verdict' => 'skip',
                'headline' => 'On-site in Brisbane; no relocation route.',
                'dealbreakers' => [[
                    'issue' => 'Requires Brisbane location',
                    'category' => 'location',
                    'severity' => 'absolute',
                    'evidence' => 'This role is based on-site in Brisbane.',
                    'confidence' => 'certain',
                ]],
            ],
        ]);
    }

    /**
     * The model replied, but not with valid JSON.
     */
    public function unparsed(): static
    {
        return $this->state(fn (): array => [
            'verdict' => null,
            'result' => null,
            'raw' => 'Sorry, I cannot help with that.',
            'parse_error' => 'could not parse JSON from model output',
        ]);
    }
}
