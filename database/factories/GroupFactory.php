<?php

namespace Database\Factories;

use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Group>
 */
class GroupFactory extends Factory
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
            'name' => fake()->words(2, true),
            'creator_user_id' => User::factory(),
            'leader_user_id' => fn (array $attributes) => $attributes['creator_user_id'],
            'archived_at' => null,
        ];
    }

    /**
     * Indicate that the group has been archived.
     */
    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'archived_at' => now(),
        ]);
    }
}
