<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewBoard(User $user, Group $group): bool
    {
        return ! $group->isArchived() && $group->isLeader($user);
    }

    public function create(User $user, Group $group): bool
    {
        return ! $group->isArchived() && $group->isLeader($user);
    }

    public function view(User $user, Task $task): bool
    {
        $task->loadMissing(['project.group', 'assignment']);
        $group = $task->project?->group;

        if (! $group || $group->isArchived() || ! $group->hasMember($user)) {
            return false;
        }

        return $group->isLeader($user)
            || $this->isAssignee($user, $task)
            || $this->isAssignedReviewer($user, $task);
    }

    public function updateStatus(User $user, Task $task): bool
    {
        $task->loadMissing(['project.group', 'assignment']);
        $group = $task->project?->group;

        if (! $group || $group->isArchived() || ! $group->hasMember($user)) {
            return false;
        }

        return $this->isAssignee($user, $task)
            || $this->canReview($user, $task);
    }

    public function isAssignee(User $user, Task $task): bool
    {
        $task->loadMissing('assignment');

        return $task->assignment !== null && (int) $task->assignment->user_id === (int) $user->id;
    }

    public function isAssignedReviewer(User $user, Task $task): bool
    {
        return $task->reviewer_user_id !== null && (int) $task->reviewer_user_id === (int) $user->id;
    }

    /**
     * Determine whether the user can review a task (approve or request changes).
     * A Group Leader can self-approve only when no Assigned Reviewer is set.
     */
    public function canReview(User $user, Task $task): bool
    {
        $task->loadMissing(['project.group', 'assignment']);
        $group = $task->project?->group;

        if (! $group || $group->isArchived() || ! $group->hasMember($user)) {
            return false;
        }

        if ($this->isAssignedReviewer($user, $task)) {
            return true;
        }

        if (! $group->isLeader($user)) {
            return false;
        }

        if ($this->isAssignee($user, $task) && $task->reviewer_user_id !== null) {
            return false;
        }

        return true;
    }

    /**
     * Return the status values the given user may transition the task into from its current status.
     *
     * @return list<string>
     */
    public function allowedStatusTransitions(User $user, Task $task): array
    {
        $task->loadMissing(['project.group', 'assignment']);
        $group = $task->project?->group;

        if (! $group || $group->isArchived() || ! $group->hasMember($user)) {
            return [];
        }

        $transitions = [];

        if ($this->isAssignee($user, $task)) {
            $transitions = match ($task->status) {
                Task::STATUS_TODO => [Task::STATUS_IN_PROGRESS, Task::STATUS_FOR_REVIEW],
                Task::STATUS_IN_PROGRESS => [Task::STATUS_FOR_REVIEW],
                default => [],
            };
        }

        if ($this->canReview($user, $task) && $task->status === Task::STATUS_FOR_REVIEW) {
            $transitions = [
                ...$transitions,
                Task::STATUS_IN_PROGRESS,
                Task::STATUS_COMPLETED,
            ];
        }

        return array_values(array_unique($transitions));
    }
}
