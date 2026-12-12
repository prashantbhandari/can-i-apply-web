<?php

namespace Database\Factories;

use App\Models\Resume;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Auth;

/**
 * @extends Factory<Resume>
 */
class ResumeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => Auth::id() ?? User::factory(),
            'original_filename' => 'resume.pdf',
            'path' => 'resumes/'.fake()->uuid().'.pdf',
            'mime_type' => 'application/pdf',
            'size' => fake()->numberBetween(10_000, 500_000),
            'extracted_text' => 'Senior PHP Developer with 7 years of experience in Laravel and MySQL.',
            'parsed_data' => [
                'experience' => [
                    'yearsExperience' => 7,
                    'seniority' => 'senior',
                    'targetRoles' => ['Backend Engineer'],
                    'primaryStack' => ['PHP', 'Laravel', 'MySQL'],
                    'secondaryTech' => ['Docker'],
                    'education' => 'bachelors',
                ],
                'location' => ['country' => 'Nepal'],
                'languages' => [['language' => 'English', 'proficiency' => 'fluent']],
            ],
            'parse_error' => null,
        ];
    }

    /**
     * The file was stored, but nothing could be extracted from it.
     */
    public function unparsed(): static
    {
        return $this->state(fn (): array => [
            'parsed_data' => null,
            'parse_error' => 'The model did not return valid JSON.',
        ]);
    }
}
