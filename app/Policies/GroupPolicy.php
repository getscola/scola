<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\User;

class GroupPolicy
{
    public function view(User $user, Group $group): bool
    {
        return ! $group->isArchived() && $group->hasMember($user);
    }

    public function viewSettings(User $user, Group $group): bool
    {
        return ! $group->isArchived() && $group->isLeader($user);
    }

    public function manageInvites(User $user, Group $group): bool
    {
        return ! $group->isArchived() && $group->isLeader($user);
    }

    public function removeMember(User $user, Group $group): bool
    {
        return ! $group->isArchived() && $group->isLeader($user);
    }

    public function transferLeadership(User $user, Group $group): bool
    {
        return ! $group->isArchived() && $group->isLeader($user);
    }

    public function leave(User $user, Group $group): bool
    {
        return ! $group->isArchived() && $group->hasMember($user);
    }
}
