<?php

namespace App\Actions\Groups;

use App\Models\Group;
use App\Models\GroupMember;
use App\Models\RoleAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateGroupAction
{
    public function execute(User $creator, string $name): Group
    {
        return DB::transaction(function () use ($creator, $name): Group {
            $group = Group::create([
                'name' => trim($name),
                'creator_user_id' => $creator->id,
                'leader_user_id' => $creator->id,
            ]);

            GroupMember::create([
                'group_id' => $group->id,
                'user_id' => $creator->id,
            ]);

            RoleAssignment::create([
                'group_id' => $group->id,
                'user_id' => $creator->id,
                'role_name' => 'Group Leader',
            ]);

            return $group;
        });
    }
}
