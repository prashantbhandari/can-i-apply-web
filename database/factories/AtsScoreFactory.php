<?php

namespace Database\Factories;

use App\Models\AtsScore;
use App\Models\TailoredResume;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AtsScore>
 */
class AtsScoreFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $breakdown = [
            'score' => 82,
            'summary' => 'Strong keyword alignment with a few gaps in required tools.',
            'matched_keywords' => [
                ['keyword' => 'Laravel', 'evidence' => 'Built and maintained Laravel APIs.'],
            ],
            'missing_keywords' => [
                ['keyword' => 'Kubernetes', 'importance' => 'preferred'],
            ],
            'section_checks' => [
                ['section' => 'summary', 'status' => 'present', 'note' => ''],
            ],
            'formatting_issues' => [],
            'suggestions' => [
                'Add a metrics-driven bullet to the most recent role.',
            ],
        ];

        return [
            'tailored_resume_id' => TailoredResume::factory(),
            'score' => $breakdown['score'],
            'breakdown' => $breakdown,
            'raw' => null,
            'parse_error' => null,
            'provider' => 'anthropic',
            'model' => 'claude-sonnet-5',
        ];
    }

    /**
     * The model replied, but not with valid JSON — no score is available.
     */
    public function unparsed(): static
    {
        return $this->state(fn (): array => [
            'score' => null,
            'breakdown' => null,
            'raw' => 'Sorry, I cannot help with that.',
            'parse_error' => 'The model did not return valid JSON.',
        ]);
    }
}
