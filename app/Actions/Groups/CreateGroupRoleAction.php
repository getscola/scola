<?php

namespace App\Actions\Groups;

use App\Exceptions\Groups\GroupActionException;
use App\Models\Group;
use App\Models\GroupRole;
use Illuminate\Support\Facades\DB;

class CreateGroupRoleAction
{
    public function execute(Group $group, string $name): GroupRole
    {
        $trimmedName = trim($name);

        return DB::transaction(function () use ($group, $trimmedName): GroupRole {
            $exists = GroupRole::query()
                ->where('group_id', $group->id)
                ->where('name', $trimmedName)
                ->exists();

            if ($exists) {
                throw new GroupActionException('A role with that name already exists in this group.');
            }

            return GroupRole::create([
                'group_id' => $group->id,
                'name' => $trimmedName,
            ]);
        });
    }
}
