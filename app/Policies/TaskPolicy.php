<?php

namespace App\Policies;

use App\Models\AccessRequest;
use App\Models\Group;
use App\Models\Project;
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
        return ! $group->isArchived()
            && ($group->isLeader($user) || $group->roles()->where('leader_user_id', $user->id)->exists());
    }

    public function update(User $user, Task $task): bool
    {
        $task->loadMissing(['project.group', 'role']);
        $group = $task->project?->group;

        if (! $group || $group->isArchived() || ! $group->hasMember($user)) {
            return false;
        }

        return $group->isLeader($user) || $this->isRoleLeaderOfTask($user, $task);
    }

    public function hasIntrinsicViewAccess(User $user, Task $task): bool
    {
        $task->loadMissing(['project.group', 'assignment', 'role']);
        $group = $task->project?->group;

        if (! $group || $group->isArchived() || ! $group->hasMember($user)) {
            return false;
        }

        return $group->isLeader($user)
            || $this->isRoleLeaderOfTask($user, $task)
            || $this->isAssignee($user, $task)
            || $this->isAssignedReviewer($user, $task);
    }

    public function isReadOnlyViewer(User $user, Task $task): bool
    {
        $task->loadMissing(['project.group', 'assignment', 'role']);
        $group = $task->project?->group;

        if (! $group || $group->isArchived() || ! $group->hasMember($user)) {
            return false;
        }

        if ($this->hasIntrinsicViewAccess($user, $task)) {
            return false;
        }

        return AccessRequest::hasApprovedTaskAccess($user, $task);
    }

    public function view(User $user, Task $task): bool
    {
        $task->loadMissing(['project.group', 'assignment', 'role']);
        $group = $task->project?->group;

        if (! $group || $group->isArchived() || ! $group->hasMember($user)) {
            return false;
        }

        return $this->hasIntrinsicViewAccess($user, $task)
            || AccessRequest::hasApprovedTaskAccess($user, $task);
    }

    public function updateStatus(User $user, Task $task): bool
    {
        $task->loadMissing(['project.group', 'assignment', 'role']);
        $group = $task->project?->group;

        if (! $group || $group->isArchived() || ! $group->hasMember($user)) {
            return false;
        }

        return $this->isAssignee($user, $task)
            || $this->canReview($user, $task);
    }

    public function uploadSubmission(User $user, Task $task): bool
    {
        $task->loadMissing(['project.group', 'assignment']);
        $group = $task->project?->group;

        if (! $group || $group->isArchived() || ! $group->hasMember($user)) {
            return false;
        }

        return $this->isAssignee($user, $task);
    }

    public function requestDeadlineExtension(User $user, Task $task): bool
    {
        $task->loadMissing(['project.group', 'assignment']);
        $project = $task->project;
        $group = $project instanceof Project ? $project->group : null;

        if (! $group instanceof Group || $group->isArchived() || ! $group->hasMember($user)) {
            return false;
        }

        return $this->isAssignee($user, $task);
    }

    /**
     * Determine whether the user can approve or reject deadline extension requests.
     * Only the Group Leader or that task's Role Leader may decide.
     * Role Leaders cannot decide extensions on their own assigned tasks.
     * Group Leaders can decide their own only when no Assigned Reviewer is set.
     */
    public function decideDeadlineExtension(User $user, Task $task): bool
    {
        $task->loadMissing(['project.group', 'assignment', 'role']);
        $project = $task->project;
        $group = $project instanceof Project ? $project->group : null;

        if (! $group instanceof Group || $group->isArchived() || ! $group->hasMember($user)) {
            return false;
        }

        if ($group->isLeader($user)) {
            return ! ($this->isAssignee($user, $task) && $task->reviewer_user_id !== null);
        }

        if ($this->isRoleLeaderOfTask($user, $task)) {
            return ! $this->isAssignee($user, $task);
        }

        return false;
    }

    public function askClarification(User $user, Task $task): bool
    {
        $task->loadMissing(['project.group', 'assignment']);
        $project = $task->project;
        $group = $project instanceof Project ? $project->group : null;

        if (! $group instanceof Group || $group->isArchived() || ! $group->hasMember($user)) {
            return false;
        }

        return $this->isAssignee($user, $task);
    }

    /**
     * Determine whether the user can answer clarification questions on a task.
     * Only the Group Leader or that task's Role Leader may answer.
     * A Role Leader cannot answer clarifications for their own assigned task,
     * and a Group Leader can answer their own only when no Assigned Reviewer is set.
     */
    public function answerClarification(User $user, Task $task): bool
    {
        $task->loadMissing(['project.group', 'assignment', 'role']);
        $project = $task->project;
        $group = $project instanceof Project ? $project->group : null;

        if (! $group instanceof Group || $group->isArchived() || ! $group->hasMember($user)) {
            return false;
        }

        if ($group->isLeader($user)) {
            return ! ($this->isAssignee($user, $task) && $task->reviewer_user_id !== null);
        }

        if ($this->isRoleLeaderOfTask($user, $task)) {
            return ! $this->isAssignee($user, $task);
        }

        return false;
    }

    public function isRoleLeaderOfTask(User $user, Task $task): bool
    {
        $task->loadMissing('role');

        return $task->role !== null && $task->role->isLeader($user);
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
     * A Role Leader can never review or reopen their own assigned task.
     */
    public function canReview(User $user, Task $task): bool
    {
        $task->loadMissing(['project.group', 'assignment', 'role']);
        $group = $task->project?->group;

        if (! $group || $group->isArchived() || ! $group->hasMember($user)) {
            return false;
        }

        if ($this->isAssignedReviewer($user, $task)) {
            return true;
        }

        if ($group->isLeader($user)) {
            return ! ($this->isAssignee($user, $task) && $task->reviewer_user_id !== null);
        }

        if ($this->isRoleLeaderOfTask($user, $task)) {
            return ! $this->isAssignee($user, $task);
        }

        return false;
    }

    /**
     * Return the status values the given user may transition the task into from its current status.
     *
     * @return list<string>
     */
    public function allowedStatusTransitions(User $user, Task $task): array
    {
        $task->loadMissing(['project.group', 'assignment', 'role']);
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
