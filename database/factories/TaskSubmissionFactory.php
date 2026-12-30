<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TaskSubmission>
 */
class TaskSubmissionFactory extends Factory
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
            'task_id' => Task::factory(),
            'user_id' => User::factory(),
            'version' => 1,
            'original_name' => 'submission.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => fake()->numberBetween(1024, 512000),
            'storage_path' => 'submissions/'.Str::uuid().'.pdf',
        ];
    }
}
