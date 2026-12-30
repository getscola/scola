<?php

namespace Database\Factories;

use App\Models\Group;
use App\Models\GroupRole;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GroupRole>
 */
class GroupRoleFactory extends Factory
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
            'name' => fake()->unique()->words(2, true),
            'leader_user_id' => null,
        ];
    }
}
