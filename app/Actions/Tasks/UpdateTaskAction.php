<?php

namespace App\Actions\Tasks;

use App\Exceptions\Tasks\TaskActionException;
use App\Models\GroupRole;
use App\Models\GroupRoleMember;
use App\Models\Task;
use App\Models\TaskAssignment;
use App\Models\User;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class UpdateTaskAction
{
    public function __construct(
        private readonly NotificationDispatcher $notifications,
    ) {}

    /**
     * @param  array{title?: string, description?: string|null, role_id?: int|null, assignee_user_id?: int|null, reviewer_user_id?: int|null, priority?: string, due_at?: string|null}  $data
     */
    public function execute(Task $task, User $actor, array $data): Task
    {
        return DB::transaction(function () use ($task, $actor, $data): Task {
            $lockedTask = Task::query()
                ->with(['project.group', 'assignment', 'role'])
                ->whereKey($task->id)
                ->lockForUpdate()
                ->firstOrFail();

            $group = $lockedTask->project->group;
            $isGroupLeader = $group->isLeader($actor);

            $targetRoleId = array_key_exists('role_id', $data)
                ? ($data['role_id'] !== null ? (int) $data['role_id'] : null)
                : $lockedTask->role_id;
            $targetAssigneeId = array_key_exists('assignee_user_id', $data)
                ? ($data['assignee_user_id'] !== null ? (int) $data['assignee_user_id'] : null)
                : $lockedTask->assignment?->user_id;
            $targetReviewerId = array_key_exists('reviewer_user_id', $data)
                ? ($data['reviewer_user_id'] !== null ? (int) $data['reviewer_user_id'] : null)
                : $lockedTask->reviewer_user_id;

            if (! $isGroupLeader) {
                if ($lockedTask->role === null || ! $lockedTask->role->isLeader($actor)) {
                    throw new TaskActionException('You can only update tasks in roles you lead.');
                }

                if ($targetRoleId === null) {
                    throw new TaskActionException('Role leaders cannot clear the role from a task.');
                }
            }

            if ($targetRoleId !== null) {
                $role = GroupRole::query()
                    ->where('group_id', $group->id)
                    ->whereKey($targetRoleId)
                    ->lockForUpdate()
                    ->first();

                if ($role === null) {
                    throw new TaskActionException('The selected role was not found in this group.');
                }

                if (! $isGroupLeader && ! $role->isLeader($actor)) {
                    throw new TaskActionException('You can only move tasks to roles you lead.');
                }
            }

            if ($targetAssigneeId !== null) {
                if (! $group->memberships()->where('user_id', $targetAssigneeId)->exists()) {
                    throw new TaskActionException('The assignee must be an active member of this group.');
                }

                if ($targetRoleId !== null && ! GroupRoleMember::query()
                    ->where('role_id', $targetRoleId)
                    ->where('user_id', $targetAssigneeId)
                    ->exists()) {
                    throw new TaskActionException('The assignee must be a member of the selected role.');
                }
            }

            if ($targetReviewerId !== null) {
                if ($targetAssigneeId !== null && $targetReviewerId === $targetAssigneeId) {
                    throw new TaskActionException('The reviewer must be a different member than the assignee.');
                }

                if (! $group->memberships()->where('user_id', $targetReviewerId)->exists()) {
                    throw new TaskActionException('The reviewer must be an active member of this group.');
                }
            }

            /** @var TaskAssignment|null $currentAssignment */
            $currentAssignment = $lockedTask->assignment;
            $previousAssigneeId = $currentAssignment?->user_id;
            /** @var Carbon|null $currentDueAt */
            $currentDueAt = $lockedTask->due_at;
            $previousDueAt = $currentDueAt?->toIso8601String();

            foreach (['title', 'description', 'priority', 'due_at'] as $field) {
                if (array_key_exists($field, $data)) {
                    $lockedTask->setAttribute($field, $data[$field]);
                }
            }

            $lockedTask->role_id = $targetRoleId;
            $lockedTask->reviewer_user_id = $targetReviewerId;
            $lockedTask->save();

            if ($targetAssigneeId === null) {
                $lockedTask->assignment()->delete();
            } else {
                $lockedTask->assignment()->updateOrCreate(
                    ['task_id' => $lockedTask->id],
                    ['user_id' => $targetAssigneeId],
                );
            }

            $targetUrl = route('groups.tasks.show', [$group, $lockedTask]);

            /** @var Carbon|null $updatedDueAt */
            $updatedDueAt = $lockedTask->due_at;
            if ($targetAssigneeId !== null && $targetAssigneeId !== $previousAssigneeId) {
                $this->notifications->dispatch(
                    recipients: $targetAssigneeId,
                    eventType: 'task_assigned',
                    message: "You were assigned a task: \"{$lockedTask->title}\".",
                    targetUrl: $targetUrl,
                    excludeActor: $actor,
                );
            } elseif ($targetAssigneeId !== null && array_key_exists('due_at', $data) && $updatedDueAt?->toIso8601String() !== $previousDueAt) {
                $this->notifications->dispatch(
                    recipients: $targetAssigneeId,
                    eventType: 'task_due_date_changed',
                    message: "The due date for task \"{$lockedTask->title}\" was updated.",
                    targetUrl: $targetUrl,
                    excludeActor: $actor,
                );
            }

            return $lockedTask->load(['assignee:users.id,users.name,users.email', 'reviewer:id,name,email', 'role:id,group_id,name,leader_user_id']);
        });
    }
}
