<?php

namespace App\Queries\Dashboard;

use App\Models\Group;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonInterface;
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
            ->map(function (Task $task): array {
                /** @var Project $project */
                $project = $task->project;
                /** @var Group $group */
                $group = $project->group;
                /** @var CarbonInterface|null $dueAt */
                $dueAt = $task->due_at;

                return [
                    'public_id' => $task->public_id,
                    'title' => $task->title,
                    'status' => $task->status,
                    'priority' => $task->priority,
                    'due_at' => $dueAt?->toIso8601String(),
                    'project' => [
                        'public_id' => $project->public_id,
                        'title' => $project->title,
                    ],
                    'group' => [
                        'public_id' => $group->public_id,
                        'name' => $group->name,
                    ],
                ];
            })
            ->values()
            ->all();

        return [
            'assigned_tasks' => $assignedTasks,
        ];
    }
}
