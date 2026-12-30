<?php

namespace Database\Factories;

use App\Models\DeadlineExtensionRequest;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeadlineExtensionRequest>
 */
class DeadlineExtensionRequestFactory extends Factory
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
            'proposed_due_at' => now()->addDays(14),
            'reason' => fake()->sentence(10),
            'status' => DeadlineExtensionRequest::STATUS_PENDING,
            'decided_by' => null,
            'decided_at' => null,
        ];
    }

    /**
     * Indicate that the deadline extension request has been approved.
     */
    public function approved(?User $decider = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DeadlineExtensionRequest::STATUS_APPROVED,
            'decided_by' => $decider?->id,
            'decided_at' => now(),
        ]);
    }

    /**
     * Indicate that the deadline extension request has been rejected.
     */
    public function rejected(?User $decider = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DeadlineExtensionRequest::STATUS_REJECTED,
            'decided_by' => $decider?->id,
            'decided_at' => now(),
        ]);
    }
}
