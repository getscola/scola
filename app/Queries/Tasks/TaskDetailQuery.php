<?php

namespace App\Queries\Tasks;

use App\Models\Group;
use App\Models\Task;
use App\Models\User;
use App\Policies\TaskPolicy;

class TaskDetailQuery
{
    public function __construct(
        private readonly TaskPolicy $policy,
    ) {}

    /**
     * Return strictly allowlisted task detail fields for an authorized viewer.
     *
     * @return array<string, mixed>
     */
    public function forTask(Group $group, Task $task, User $viewer): array
    {
        $task->loadMissing([
            'project:id,public_id,title,status',
            'role:id,name',
            'assignment',
            'assignee:users.id,users.name,users.email',
            'reviewer:id,name,email',
        ]);

        return [
            'group' => [
                'public_id' => $group->public_id,
                'name' => $group->name,
                'leader_user_id' => $group->leader_user_id,
            ],
            'project' => [
                'public_id' => $task->project->public_id,
                'title' => $task->project->title,
                'status' => $task->project->status,
            ],
            'task' => [
                'public_id' => $task->public_id,
                'title' => $task->title,
                'description' => $task->description,
                'priority' => $task->priority,
                'status' => $task->status,
                'due_at' => $task->due_at?->toIso8601String(),
                'role' => $task->role ? [
                    'id' => $task->role->id,
                    'name' => $task->role->name,
                ] : null,
                'assignee' => $task->assignee ? [
                    'id' => $task->assignee->id,
                    'name' => $task->assignee->name,
                    'email' => $task->assignee->email,
                ] : null,
                'reviewer' => $task->reviewer ? [
                    'id' => $task->reviewer->id,
                    'name' => $task->reviewer->name,
                    'email' => $task->reviewer->email,
                ] : null,
                'created_at' => $task->created_at?->toIso8601String(),
                'updated_at' => $task->updated_at?->toIso8601String(),
            ],
            'allowed_status_transitions' => $this->policy->allowedStatusTransitions($viewer, $task),
            'is_read_only_viewer' => $this->policy->isReadOnlyViewer($viewer, $task),
        ];
    }
}
