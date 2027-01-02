<?php

namespace App\Actions\Tasks;

use App\Exceptions\Tasks\TaskActionException;
use App\Models\Group;
use App\Models\GroupRole;
use App\Models\GroupRoleMember;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Support\Facades\DB;

class CreateTaskAction
{
    public function __construct(
        private readonly NotificationDispatcher $notifications,
    ) {}

    /**
     * @param  array{project_id: string, role_id?: int|null, title: string, description?: string|null, assignee_user_id?: int|null, reviewer_user_id?: int|null, priority: string, due_at?: string|null}  $data
     */
    public function execute(Group $group, User $actor, array $data): Task
    {
        $roleId = isset($data['role_id']) ? (int) $data['role_id'] : null;
        $assigneeId = isset($data['assignee_user_id']) ? (int) $data['assignee_user_id'] : null;
        $reviewerId = isset($data['reviewer_user_id']) ? (int) $data['reviewer_user_id'] : null;

        if ($reviewerId !== null && $assigneeId !== null && $reviewerId === $assigneeId) {
            throw new TaskActionException('The reviewer must be a different member than the assignee.');
        }

        $isGroupLeader = $group->isLeader($actor);

        if (! $isGroupLeader && $roleId === null) {
            throw new TaskActionException('Role leaders must select a role they lead when creating a task.');
        }

        return DB::transaction(function () use ($group, $actor, $data, $roleId, $assigneeId, $reviewerId, $isGroupLeader): Task {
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

            if ($roleId !== null) {
                $role = GroupRole::query()
                    ->where('group_id', $group->id)
                    ->whereKey($roleId)
                    ->lockForUpdate()
                    ->first();

                if ($role === null) {
                    throw new TaskActionException('The selected role was not found in this group.');
                }

                if (! $isGroupLeader && ! $role->isLeader($actor)) {
                    throw new TaskActionException('You can only create tasks for roles you lead.');
                }
            }

            if ($assigneeId !== null) {
                if (! $group->memberships()->where('user_id', $assigneeId)->exists()) {
                    throw new TaskActionException('The assignee must be an active member of this group.');
                }

                if ($roleId !== null && ! GroupRoleMember::query()
                    ->where('role_id', $roleId)
                    ->where('user_id', $assigneeId)
                    ->exists()) {
                    throw new TaskActionException('The assignee must be a member of the selected role.');
                }
            }

            if ($reviewerId !== null && ! $group->memberships()->where('user_id', $reviewerId)->exists()) {
                throw new TaskActionException('The reviewer must be an active member of this group.');
            }

            $task = $project->tasks()->create([
                'role_id' => $roleId,
                'created_by' => $actor->id,
                'reviewer_user_id' => $reviewerId,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'priority' => $data['priority'],
                'status' => Task::STATUS_TODO,
                'due_at' => $data['due_at'] ?? null,
            ]);

            if ($assigneeId !== null) {
                $task->assignment()->create([
                    'user_id' => $assigneeId,
                ]);
            }

            $targetUrl = route('groups.tasks.show', [$group, $task]);
            $taskTitle = (string) $task->getAttribute('title');

            if ($assigneeId !== null) {
                $this->notifications->dispatch(
                    recipients: $assigneeId,
                    eventType: 'task_assigned',
                    message: "You were assigned a task: \"{$taskTitle}\".",
                    targetUrl: $targetUrl,
                    excludeActor: $actor,
                );
            }

            if ($reviewerId !== null) {
                $this->notifications->dispatch(
                    recipients: $reviewerId,
                    eventType: 'task_assigned',
                    message: "You were assigned as reviewer for task: \"{$taskTitle}\".",
                    targetUrl: $targetUrl,
                    excludeActor: $actor,
                );
            }

            return $task->load(['assignee:users.id,users.name,users.email', 'reviewer:id,name,email']);
        });
    }
}
