<?php

namespace Database\Factories;

use App\Models\Analysis;
use App\Models\CoverLetter;
use App\Models\Resume;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CoverLetter>
 */
class CoverLetterFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'analysis_id' => Analysis::factory(),
            'resume_id' => Resume::factory(),
            'content' => "Dear Hiring Manager,\n\nI am writing to apply for the Backend Engineer role. Over seven years I have built and maintained Laravel APIs at Acme Co.\n\nI would welcome the chance to discuss how my experience fits your team.\n\nSincerely,\nJane Doe",
            'provider' => 'anthropic',
            'model' => 'claude-sonnet-5',
        ];
    }
}
