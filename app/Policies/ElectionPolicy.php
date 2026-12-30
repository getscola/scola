<?php

namespace App\Policies;

use App\Models\Election;
use App\Models\Group;
use App\Models\User;

class ElectionPolicy
{
    public function viewAny(User $user, Group $group): bool
    {
        return ! $group->isArchived() && $group->hasMember($user);
    }

    public function create(User $user, Group $group): bool
    {
        return ! $group->isArchived() && $group->hasMember($user);
    }

    public function nominate(User $user, Election $election): bool
    {
        return $this->isActiveGroupMember($user, $election);
    }

    public function consent(User $user, Election $election): bool
    {
        if (! $this->isActiveGroupMember($user, $election)) {
            return false;
        }

        return $election->candidates()
            ->where('user_id', $user->id)
            ->exists();
    }

    public function open(User $user, Election $election): bool
    {
        return $this->canManage($user, $election);
    }

    public function vote(User $user, Election $election): bool
    {
        return $this->isActiveGroupMember($user, $election);
    }

    public function close(User $user, Election $election): bool
    {
        return $this->canManage($user, $election);
    }

    public function respond(User $user, Election $election): bool
    {
        return $this->isActiveGroupMember($user, $election)
            && $election->isWinner($user);
    }

    private function isActiveGroupMember(User $user, Election $election): bool
    {
        $election->loadMissing('group');
        $group = $election->group;

        return $group !== null
            && ! $group->isArchived()
            && $group->hasMember($user);
    }

    private function canManage(User $user, Election $election): bool
    {
        if (! $this->isActiveGroupMember($user, $election)) {
            return false;
        }

        return $election->isCreator($user) || $election->group->isLeader($user);
    }
}
