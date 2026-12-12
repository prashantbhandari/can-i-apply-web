<?php

namespace Database\Factories;

use App\Models\JobCandidate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Auth;

/**
 * @extends Factory<JobCandidate>
 */
class JobCandidateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $url = fake()->unique()->url();

        return [
            'user_id' => Auth::id() ?? User::factory(),
            'source' => 'Remotive',
            'url' => $url,
            'url_hash' => sha1($url),
            'title' => 'Backend Engineer',
            'company' => 'Acme',
            'location' => 'Worldwide',
            'description' => 'We need a Laravel developer to build APIs.',
            'status' => JobCandidate::NEW,
        ];
    }
}
