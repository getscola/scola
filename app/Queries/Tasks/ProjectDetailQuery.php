<?php

namespace App\Queries\Tasks;

use App\Models\AccessRequest;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ProjectDetailQuery
{
    /**
     * Return project metadata and strictly the tasks the viewer is permitted to see.
     *
     * @return array<string, mixed>
     */
    public function forProject(Project $project, User $viewer): array
    {
        $group = $project->group;
        $isLeader = $group->isLeader($viewer);

        $tasksQuery = $project->tasks()
            ->with([
                'role:id,name',
                'assignee:users.id,users.name,users.email',
                'reviewer:id,name,email',
            ])
            ->orderBy('created_at');

        if (! $isLeader) {
            $tasksQuery->where(function (Builder $query) use ($group, $viewer): void {
                $query->whereHas('assignment', fn (Builder $q) => $q->where('user_id', $viewer->id))
                    ->orWhere('reviewer_user_id', $viewer->id)
                    ->orWhereHas('role', fn (Builder $q) => $q->where('leader_user_id', $viewer->id))
                    ->orWhereHas('accessRequests', fn (Builder $q) => $q
                        ->where('group_id', $group->id)
                        ->where('requester_id', $viewer->id)
                        ->where('status', AccessRequest::STATUS_APPROVED))
                    ->orWhereHas('role.accessRequests', fn (Builder $q) => $q
                        ->where('group_id', $group->id)
                        ->where('requester_id', $viewer->id)
                        ->where('status', AccessRequest::STATUS_APPROVED));
            });
        }

        $tasks = $tasksQuery
            ->get()
            ->map(fn (Task $task): array => [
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
            ])
            ->values()
            ->all();

        return [
            'group' => [
                'public_id' => $group->public_id,
                'name' => $group->name,
                'leader_user_id' => $group->leader_user_id,
            ],
            'project' => [
                'public_id' => $project->public_id,
                'title' => $project->title,
                'description' => $project->description,
                'target_deadline' => $project->target_deadline?->toDateString(),
                'status' => $project->status,
                'created_at' => $project->created_at?->toIso8601String(),
                'updated_at' => $project->updated_at?->toIso8601String(),
            ],
            'tasks' => $tasks,
        ];
    }
}
