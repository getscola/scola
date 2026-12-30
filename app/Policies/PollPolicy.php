<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\Poll;
use App\Models\User;

class PollPolicy
{
    public function viewAny(User $user, Group $group): bool
    {
        return ! $group->isArchived() && $group->hasMember($user);
    }

    public function create(User $user, Group $group): bool
    {
        return ! $group->isArchived() && $group->hasMember($user);
    }

    public function vote(User $user, Poll $poll): bool
    {
        $poll->loadMissing('group');
        $group = $poll->group;

        return $group !== null && ! $group->isArchived() && $group->hasMember($user);
    }

    public function close(User $user, Poll $poll): bool
    {
        return $this->canManage($user, $poll);
    }

    public function cancel(User $user, Poll $poll): bool
    {
        return $this->canManage($user, $poll);
    }

    private function canManage(User $user, Poll $poll): bool
    {
        $poll->loadMissing('group');
        $group = $poll->group;

        if (! $group || $group->isArchived() || ! $group->hasMember($user)) {
            return false;
        }

        return (int) $poll->created_by === (int) $user->id || $group->isLeader($user);
    }
}
