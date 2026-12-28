<?php

namespace App\Actions\Tasks;

use App\Exceptions\Tasks\TaskActionException;
use App\Models\Group;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateTaskAction
{
    /**
     * @param  array{project_id: string, title: string, description?: string|null, assignee_user_id: int, reviewer_user_id?: int|null, priority: string, due_at?: string|null}  $data
     */
    public function execute(Group $group, User $actor, array $data): Task
    {
        $assigneeId = (int) $data['assignee_user_id'];
        $reviewerId = isset($data['reviewer_user_id']) ? (int) $data['reviewer_user_id'] : null;

        if ($reviewerId !== null && $reviewerId === $assigneeId) {
            throw new TaskActionException('The reviewer must be a different member than the assignee.');
        }

        return DB::transaction(function () use ($group, $actor, $data, $assigneeId, $reviewerId): Task {
            $project = Project::query()
                ->where('group_id', $group->id)
                ->where('public_id', $data['project_id'])
                ->lockForUpdate()
                ->first();

            if ($project === null) {
                throw new TaskActionException('The selected project was not found in this group.');
            }

            if ($project->isArchived()) {
                throw new TaskActionException('Tasks cannot be added to an archived project.');
            }

            if (! $group->memberships()->where('user_id', $assigneeId)->exists()) {
                throw new TaskActionException('The assignee must be an active member of this group.');
            }

            if ($reviewerId !== null && ! $group->memberships()->where('user_id', $reviewerId)->exists()) {
                throw new TaskActionException('The reviewer must be an active member of this group.');
            }

            $task = $project->tasks()->create([
                'created_by' => $actor->id,
                'reviewer_user_id' => $reviewerId,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'priority' => $data['priority'],
                'status' => Task::STATUS_TODO,
                'due_at' => $data['due_at'] ?? null,
            ]);

            $task->assignment()->create([
                'user_id' => $assigneeId,
            ]);

            return $task->load(['assignee:users.id,users.name,users.email', 'reviewer:id,name,email']);
        });
    }
}
