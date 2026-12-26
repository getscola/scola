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
            $invite = GroupInvitation::where('code', $normalized)
                ->lockForUpdate()
                ->first();

            if ($invite === null || ! $invite->isUsable()) {
                throw new GroupActionException('That invite code is invalid, expired, or has been revoked.');
            }

            $group = Group::whereKey($invite->group_id)
                ->lockForUpdate()
                ->firstOrFail();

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
