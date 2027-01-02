<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => (string) Str::orderedUuid(),
            'project_id' => Project::factory(),
            'role_id' => null,
            'created_by' => User::factory(),
            'reviewer_user_id' => null,
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'priority' => Task::PRIORITY_MEDIUM,
            'status' => Task::STATUS_TODO,
            'due_at' => now()->addDays(7),
        ];
    }

    /**
     * Indicate that the task is currently in progress.
     */
    public function inProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Task::STATUS_IN_PROGRESS,
        ]);
    }

    /**
     * Indicate that the task is awaiting review.
     */
    public function forReview(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Task::STATUS_FOR_REVIEW,
        ]);
    }

    /**
     * Indicate that the task has been completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Task::STATUS_COMPLETED,
        ]);
    }

    /**
     * Indicate that the task has urgent priority.
     */
    public function urgent(): static
    {
        return $this->state(fn (array $attributes) => [
            'priority' => Task::PRIORITY_URGENT,
        ]);
    }
}
