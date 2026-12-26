<?php

namespace App\Actions\Groups;

use App\Models\Group;
use App\Models\GroupInvitation;

class RevokeGroupInviteAction
{
    public function execute(Group $group, GroupInvitation $invite): void
    {
        if ((int) $invite->group_id !== (int) $group->id) {
            abort(404);
        }

        if ($invite->revoked_at === null) {
            $invite->update(['revoked_at' => now()]);
        }
    }
}
