<?php

namespace App\Queries\Tasks;

use App\Models\Group;
use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;

class GroupTasksQuery
{
    /**
     * @param  array{project?: string|null, status?: string|null, priority?: string|null, assignee?: int|string|null, role?: int|string|null}  $filters
     * @return array<string, mixed>
     */
    public function forGroup(Group $group, array $filters = []): array
    {
        $query = Task::query()
            ->with([
                'project:id,public_id,title',
                'role:id,name',
                'assignee:users.id,users.name,users.email',
                'reviewer:id,name,email',
            ])
            ->whereHas('project', function (Builder $q) use ($group, $filters): void {
                $q->where('group_id', $group->id);

                if (! empty($filters['project'])) {
                    $q->where('public_id', $filters['project']);
                }
            })
            ->orderBy('created_at');

        if (! empty($filters['status']) && in_array($filters['status'], Task::STATUSES, true)) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['priority']) && in_array($filters['priority'], Task::PRIORITIES, true)) {
            $query->where('priority', $filters['priority']);
        }

        if (! empty($filters['assignee'])) {
            $assigneeId = (int) $filters['assignee'];
            $query->whereHas('assignment', fn (Builder $q) => $q->where('user_id', $assigneeId));
        }

        if (! empty($filters['role']) && is_numeric($filters['role'])) {
            $query->where('role_id', (int) $filters['role']);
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
            'tasks' => $tasks,
        ];
    }
}
