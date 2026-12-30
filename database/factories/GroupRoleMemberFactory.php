<?php

namespace Database\Factories;

use App\Models\GroupRole;
use App\Models\GroupRoleMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GroupRoleMember>
 */
class GroupRoleMemberFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role_id' => GroupRole::factory(),
            'user_id' => User::factory(),
        ];
    }
}
