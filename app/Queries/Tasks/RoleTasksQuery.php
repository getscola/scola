<?php

namespace App\Queries\Tasks;

use App\Models\Group;
use App\Models\GroupRole;
use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;

class RoleTasksQuery
{
    /**
     * @param  array{status?: string|null, priority?: string|null}  $filters
     * @return array<string, mixed>
     */
    public function forRole(Group $group, GroupRole $role, array $filters = []): array
    {
        $query = Task::query()
            ->with([
                'project:id,public_id,title',
                'role:id,name',
                'assignee:users.id,users.name,users.email',
                'reviewer:id,name,email',
            ])
            ->where('role_id', $role->id)
            ->whereHas('project', fn (Builder $q) => $q->where('group_id', $group->id))
            ->orderBy('created_at');

        if (! empty($filters['status']) && in_array($filters['status'], Task::STATUSES, true)) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['priority']) && in_array($filters['priority'], Task::PRIORITIES, true)) {
            $query->where('priority', $filters['priority']);
        }

        $tasks = $query
            ->get()
            ->map(fn (Task $task): array => [
                'public_id' => $task->public_id,
                'title' => $task->title,
                'description' => $task->description,
                'priority' => $task->priority,
                'status' => $task->status,
                'due_at' => $task->due_at?->toIso8601String(),
                'project' => [
                    'public_id' => $task->project->public_id,
                    'title' => $task->project->title,
                ],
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
            ])
            ->values()
            ->all();

        return [
            'group' => [
                'public_id' => $group->public_id,
                'name' => $group->name,
                'leader_user_id' => $group->leader_user_id,
            ],
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'leader_user_id' => $role->leader_user_id,
            ],
            'tasks' => $tasks,
        ];
    }
}
