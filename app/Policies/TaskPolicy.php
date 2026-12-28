<?php

namespace App\Policies;

use App\Models\Group;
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
}
