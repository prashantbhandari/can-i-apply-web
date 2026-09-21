<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Services\JobAnalysis\ProfileSchema;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profile>
 */
class ProfileFactory extends Factory
{
    /**
     * A complete profile that passes ProfileSchema::validate().
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $data = ProfileSchema::defaults();
        $data['experience']['targetRoles'] = ['Backend Engineer'];
        $data['experience']['primaryStack'] = ['PHP', 'Laravel'];
        $data['location']['country'] = 'Nepal';
        $data['location']['timezone'] = 'Asia/Kathmandu';
        $data['location']['workAuth']['remoteAnywhere'] = true;

        return ['data' => $data];
    }

    /**
     * A profile missing the fields that decide most verdicts.
     */
    public function incomplete(): static
    {
        return $this->state(fn (): array => ['data' => ProfileSchema::defaults()]);
    }
}
