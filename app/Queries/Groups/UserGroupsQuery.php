<?php

namespace App\Queries\Groups;

use App\Models\Group;
use App\Models\User;

class UserGroupsQuery
{
    /**
     * @return list<array{public_id: string, name: string, is_leader: bool}>
     */
    public function forUser(User $user): array
    {
        return $user->groups()
            ->active()
            ->orderBy('groups.name')
            ->get(['groups.id', 'groups.public_id', 'groups.name', 'groups.leader_user_id'])
            ->map(fn (Group $group): array => [
                'public_id' => $group->public_id,
                'name' => $group->name,
                'is_leader' => (int) $group->leader_user_id === (int) $user->id,
            ])
            ->values()
            ->all();
    }
}
