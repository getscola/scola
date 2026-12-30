<?php

namespace App\Policies;

use App\Models\AccessRequest;
use App\Models\Group;
use App\Models\GroupRole;
use App\Models\Task;
use App\Models\User;

class AccessRequestPolicy
{
    public function __construct(
        private readonly TaskPolicy $taskPolicy,
        private readonly GroupRolePolicy $rolePolicy,
    ) {}

    public function viewAny(User $user, Group $group): bool
    {
        return ! $group->isArchived()
            && $group->hasMember($user)
            && ($group->isLeader($user) || $group->roles()->where('leader_user_id', $user->id)->exists());
    }

    public function requestTask(User $user, Task $task): bool
    {
        $task->loadMissing(['project.group', 'assignment', 'role']);
        $group = $task->project?->group;

        if (! $group || $group->isArchived() || ! $group->hasMember($user)) {
            return false;
        }

        return ! $this->taskPolicy->hasIntrinsicViewAccess($user, $task);
    }

    public function requestRole(User $user, GroupRole $role): bool
    {
        $role->loadMissing('group');
        $group = $role->group;

        if (! $group || $group->isArchived() || ! $group->hasMember($user)) {
            return false;
        }

        return ! $this->rolePolicy->hasIntrinsicViewAccess($user, $role);
    }

    public function decide(User $user, AccessRequest $accessRequest): bool
    {
        return $this->canManage($user, $accessRequest);
    }

    public function revoke(User $user, AccessRequest $accessRequest): bool
    {
        return $this->canManage($user, $accessRequest);
    }

    private function canManage(User $user, AccessRequest $accessRequest): bool
    {
        $accessRequest->loadMissing(['group', 'task.role', 'role']);
        $group = $accessRequest->group;

        if (! $group || $group->isArchived() || ! $group->hasMember($user)) {
            return false;
        }

        if ($group->isLeader($user)) {
            return true;
        }

        if ($accessRequest->task_id !== null) {
            return $accessRequest->task?->role !== null
                && $accessRequest->task->role->isLeader($user);
        }

        return $accessRequest->role !== null
            && $accessRequest->role->isLeader($user);
    }
}
