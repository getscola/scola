<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\TaskFeedback;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskFeedback>
 */
class TaskFeedbackFactory extends Factory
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
            'action_type' => TaskFeedback::ACTION_NOTE,
            'body' => fake()->sentence(10),
        ];
    }

    /**
     * Indicate that the feedback approves the task.
     */
    public function approve(): static
    {
        return $this->state(fn (array $attributes) => [
            'action_type' => TaskFeedback::ACTION_APPROVE,
        ]);
    }

    /**
     * Indicate that the feedback requests changes.
     */
    public function requestChanges(): static
    {
        return $this->state(fn (array $attributes) => [
            'action_type' => TaskFeedback::ACTION_REQUEST_CHANGES,
        ]);
    }

    /**
     * Indicate that the feedback reopens the task.
     */
    public function reopen(): static
    {
        return $this->state(fn (array $attributes) => [
            'action_type' => TaskFeedback::ACTION_REOPEN,
        ]);
    }
}
