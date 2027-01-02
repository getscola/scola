<?php

namespace App\Policies;

use App\Models\AccessRequest;
use App\Models\Group;
use App\Models\GroupRole;
use App\Models\User;

class GroupRolePolicy
{
    public function manage(User $user, Group $group): bool
    {
        return ! $group->isArchived() && $group->isLeader($user);
    }

    public function hasIntrinsicViewAccess(User $user, GroupRole $role): bool
    {
        $role->loadMissing('group');
        $group = $role->group;

        return $group !== null
            && ! $group->isArchived()
            && $group->hasMember($user)
            && ($group->isLeader($user) || $role->isLeader($user));
    }

    public function viewTasks(User $user, GroupRole $role): bool
    {
        $role->loadMissing('group');
        $group = $role->group;

        if ($group === null || $group->isArchived() || ! $group->hasMember($user)) {
            return false;
        }

        return $group->isLeader($user)
            || $role->isLeader($user)
            || AccessRequest::hasApprovedRoleAccess($user, $role);
    }
}
