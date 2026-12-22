<?php

namespace Database\Factories;

use App\Models\Analysis;
use App\Models\JobChatMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobChatMessage>
 */
class JobChatMessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'analysis_id' => Analysis::factory(),
            'role' => JobChatMessage::ROLE_USER,
            'content' => 'Does this role accept remote developers from Nepal?',
            'provider' => null,
            'model' => null,
        ];
    }

    public function fromAssistant(): static
    {
        return $this->state(fn (): array => [
            'role' => JobChatMessage::ROLE_ASSISTANT,
            'content' => 'The posting says the role is remote within the EU only, so Nepal is not covered.',
            'provider' => 'anthropic',
            'model' => 'claude-sonnet-5',
        ]);
    }
}
