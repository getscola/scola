<?php

namespace App\Actions\Groups;

use App\Exceptions\Groups\GroupActionException;
use App\Models\GroupRole;
use Illuminate\Support\Facades\DB;

class UpdateGroupRoleAction
{
    public function execute(GroupRole $role, string $name): GroupRole
    {
        $trimmedName = trim($name);

        return DB::transaction(function () use ($role, $trimmedName): GroupRole {
            $lockedRole = GroupRole::query()
                ->whereKey($role->id)
                ->lockForUpdate()
                ->firstOrFail();

            $exists = GroupRole::query()
                ->where('group_id', $lockedRole->group_id)
                ->where('name', $trimmedName)
                ->whereKeyNot($lockedRole->id)
                ->exists();

            if ($exists) {
                throw new GroupActionException('A role with that name already exists in this group.');
            }

            $lockedRole->name = $trimmedName;
            $lockedRole->save();

            return $lockedRole;
        });
    }
}
