<?php

namespace App\Actions\Groups;

use App\Exceptions\Groups\GroupActionException;
use App\Models\Group;
use App\Models\GroupInvitation;
use App\Models\GroupMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class JoinGroupByCodeAction
{
    public function execute(User $user, string $code): Group
    {
        $normalized = strtoupper(trim($code));

        return DB::transaction(function () use ($user, $normalized): Group {
            $groupId = GroupInvitation::where('code', $normalized)->value('group_id');

            if ($groupId === null) {
                throw new GroupActionException('That invite code is invalid, expired, or has been revoked.');
            }

            $group = Group::whereKey($groupId)
                ->lockForUpdate()
                ->firstOrFail();

            $invite = GroupInvitation::where('code', $normalized)
                ->where('group_id', $group->id)
                ->lockForUpdate()
                ->first();

            if ($invite === null || ! $invite->isUsable()) {
                throw new GroupActionException('That invite code is invalid, expired, or has been revoked.');
            }

            if ($group->isArchived()) {
                throw new GroupActionException('This group has been archived and can no longer be joined.');
            }

            if ($group->hasMember($user)) {
                throw new GroupActionException('You are already a member of this group.');
            }

            GroupMember::create([
                'group_id' => $group->id,
                'user_id' => $user->id,
            ]);

            return $group;
        });
    }
}
