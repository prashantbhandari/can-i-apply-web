<?php

namespace Database\Factories;

use App\Models\Analysis;
use App\Models\Resume;
use App\Models\TailoredResume;
use App\Services\Resume\TailoredResumeSections;
use App\Services\Resume\TailoredResumeTextRenderer;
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
        $raw = [
            'contact' => [
                'name' => 'Jane Doe', 'title' => 'Senior PHP Developer', 'email' => null,
                'phone' => null, 'location' => null, 'links' => [],
            ],
            'summary' => null,
            'experience' => [[
                'title' => 'Backend Engineer', 'company' => 'Acme Co', 'location' => null,
                'startDate' => '2019', 'endDate' => '2024', 'bullets' => ['Built and maintained Laravel APIs.'],
            ]],
            'education' => [[
                'degree' => 'BSc Computer Science', 'institution' => '', 'location' => null,
                'startDate' => null, 'endDate' => null, 'details' => [],
            ]],
            'skills' => [],
            'otherSections' => [],
            'sectionOrder' => ['experience', 'education'],
        ];

        $sections = TailoredResumeSections::normalize($raw);

        return [
            'analysis_id' => Analysis::factory(),
            'resume_id' => Resume::factory(),
            'content' => TailoredResumeTextRenderer::render($sections),
            'sections' => $sections,
            'raw' => null,
            'parse_error' => null,
            'provider' => 'anthropic',
            'model' => 'claude-sonnet-5',
        ];
    }

    /**
     * The model replied, but not with valid JSON — content falls back to
     * the raw reply, and Word/PDF export is unavailable.
     */
    public function unparsed(): static
    {
        return $this->state(fn (): array => [
            'content' => 'Sorry, I cannot help with that.',
            'sections' => null,
            'raw' => 'Sorry, I cannot help with that.',
            'parse_error' => 'The model did not return valid JSON.',
        ]);
    }
}
