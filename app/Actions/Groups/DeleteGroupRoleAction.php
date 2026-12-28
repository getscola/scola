<?php

namespace App\Actions\Groups;

use App\Models\GroupRole;
use Illuminate\Support\Facades\DB;

class DeleteGroupRoleAction
{
    public function execute(GroupRole $role): void
    {
        DB::transaction(function () use ($role): void {
            $lockedRole = GroupRole::query()
                ->whereKey($role->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedRole->delete();
        });
    }
}
