<?php

namespace Database\Factories;

use App\Models\AccessRequest;
use App\Models\Group;
use App\Models\GroupRole;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccessRequest>
 */
class AccessRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'group_id' => Group::factory(),
            'requester_id' => User::factory(),
            'task_id' => Task::factory(),
            'group_role_id' => null,
            'status' => AccessRequest::STATUS_PENDING,
            'reason' => fake()->sentence(8),
            'decided_by' => null,
            'decided_at' => null,
        ];
    }

    /**
     * Target a specific group role instead of a task.
     */
    public function forRole(GroupRole $role): static
    {
        return $this->state(fn (array $attributes) => [
            'group_id' => $role->group_id,
            'task_id' => null,
            'group_role_id' => $role->id,
        ]);
    }

    /**
     * Indicate that the access request has been approved.
     */
    public function approved(?User $decider = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AccessRequest::STATUS_APPROVED,
            'decided_by' => $decider?->id,
            'decided_at' => now(),
        ]);
    }

    /**
     * Indicate that the access request has been denied.
     */
    public function denied(?User $decider = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AccessRequest::STATUS_DENIED,
            'decided_by' => $decider?->id,
            'decided_at' => now(),
        ]);
    }

    /**
     * Indicate that the access request has been revoked.
     */
    public function revoked(?User $decider = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AccessRequest::STATUS_REVOKED,
            'decided_by' => $decider?->id,
            'decided_at' => now(),
        ]);
    }
}
