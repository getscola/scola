<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user, Group $group): bool
    {
        return ! $group->isArchived() && $group->hasMember($user);
    }

    public function view(User $user, Project $project): bool
    {
        $group = $project->group;

        return ! $group->isArchived() && $group->hasMember($user);
    }

    public function create(User $user, Group $group): bool
    {
        return ! $group->isArchived() && $group->isLeader($user);
    }

    public function update(User $user, Project $project): bool
    {
        $group = $project->group;

        return ! $group->isArchived() && $group->isLeader($user);
    }
}
