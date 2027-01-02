<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\TaskClarificationRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskClarificationRequest>
 */
class TaskClarificationRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task_id' => Task::factory(),
            'user_id' => User::factory(),
            'question' => fake()->sentence(10).'?',
            'answer' => null,
            'answered_by' => null,
            'answered_at' => null,
        ];
    }

    /**
     * Indicate that the clarification request has been answered.
     */
    public function answered(?User $answerer = null): static
    {
        return $this->state(fn (array $attributes) => [
            'answer' => fake()->sentence(10),
            'answered_by' => $answerer?->id,
            'answered_at' => now(),
        ]);
    }
}
