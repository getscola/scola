<?php

namespace App\Queries\Dashboard;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class DashboardQuery
{
    /**
     * @return array{
     *     assigned_tasks: list<array{
     *         public_id: string,
     *         title: string,
     *         status: string,
     *         priority: string,
     *         due_at: string|null,
     *         project: array{public_id: string, title: string},
     *         group: array{public_id: string, name: string}
     *     }>
     * }
     */
    public function forUser(User $user): array
    {
        $assignedTasks = Task::query()
            ->with([
                'project:id,public_id,title,group_id',
                'project.group:id,public_id,name',
            ])
            ->whereHas('assignment', fn (Builder $query) => $query->where('user_id', $user->id))
            ->whereHas('project.group', function (Builder $query) use ($user): void {
                $query->whereNull('archived_at')
                    ->whereHas('memberships', fn (Builder $membershipQuery) => $membershipQuery->where('user_id', $user->id));
            })
            ->orderByRaw('due_at IS NULL ASC')
            ->orderBy('due_at')
            ->orderBy('created_at')
            ->get([
                'id',
                'public_id',
                'project_id',
                'title',
                'status',
                'priority',
                'due_at',
            ])
            ->map(fn (Task $task): array => [
                'public_id' => $task->public_id,
                'title' => $task->title,
                'status' => $task->status,
                'priority' => $task->priority,
                'due_at' => $task->due_at?->toIso8601String(),
                'project' => [
                    'public_id' => $task->project->public_id,
                    'title' => $task->project->title,
                ],
                'group' => [
                    'public_id' => $task->project->group->public_id,
                    'name' => $task->project->group->name,
                ],
            ])
            ->values()
            ->all();

        return [
            'assigned_tasks' => $assignedTasks,
        ];
    }
}
