<?php

namespace Database\Factories;

use App\Models\Analysis;
use App\Models\Resume;
use App\Models\TailoredResume;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TailoredResume>
 */
class TailoredResumeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'analysis_id' => Analysis::factory(),
            'resume_id' => Resume::factory(),
            'content' => "Jane Doe\nSenior PHP Developer\n\nExperience\n- Backend Engineer, Acme Co (2019-2024)\n  Built and maintained Laravel APIs.\n\nEducation\n- BSc Computer Science",
            'provider' => 'anthropic',
            'model' => 'claude-sonnet-5',
        ];
    }
}
