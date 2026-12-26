<?php

namespace App\Actions\Groups;

use App\Exceptions\Groups\GroupActionException;
use App\Models\Group;
use App\Models\GroupInvitation;

class RevokeGroupInviteAction
{
    /**
     * Revoke an invite belonging to the given group.
     *
     * @throws GroupActionException When the invite does not belong to the group.
     */
    public function execute(Group $group, GroupInvitation $invite): void
    {
        if ((int) $invite->group_id !== (int) $group->id) {
            throw new GroupActionException('Invite does not belong to this group.');
        }

        if ($invite->revoked_at === null) {
            $invite->update(['revoked_at' => now()]);
        }
    }
}
