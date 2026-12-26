<?php

namespace App\Actions\Groups;

use App\Exceptions\Groups\GroupActionException;
use App\Models\Group;
use App\Models\RoleAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TransferGroupLeadershipAction
{
    public function execute(Group $group, User $currentLeader, User $newLeader): Group
    {
        return DB::transaction(function () use ($group, $currentLeader, $newLeader): Group {
            $lockedGroup = Group::whereKey($group->id)->lockForUpdate()->firstOrFail();

            if ($lockedGroup->isArchived()) {
                throw new GroupActionException('Cannot transfer leadership of an archived group.');
            }

            if (! $lockedGroup->isLeader($currentLeader)) {
                throw new GroupActionException('Only the current Group Leader can transfer leadership.');
            }

            if ((int) $newLeader->id === (int) $currentLeader->id) {
                throw new GroupActionException('You are already the Group Leader.');
            }

            if (! $lockedGroup->hasMember($newLeader)) {
                throw new GroupActionException('Leadership can only be transferred to an active group member.');
            }

            $lockedGroup->update(['leader_user_id' => $newLeader->id]);

            RoleAssignment::create([
                'group_id' => $lockedGroup->id,
                'user_id' => $newLeader->id,
                'role_name' => 'Group Leader',
            ]);

            return $lockedGroup;
        });
    }
}
