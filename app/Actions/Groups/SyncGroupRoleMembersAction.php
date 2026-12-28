<?php

namespace App\Actions\Groups;

use App\Exceptions\Groups\GroupActionException;
use App\Models\GroupMember;
use App\Models\GroupRole;
use App\Models\Task;
use App\Models\TaskAssignment;
use Illuminate\Support\Facades\DB;

class SyncGroupRoleMembersAction
{
    /**
     * @param  array<int, int|string>  $memberIds
     */
    public function execute(GroupRole $role, array $memberIds, ?int $leaderUserId): GroupRole
    {
        $normalizedMemberIds = array_values(array_unique(array_map('intval', $memberIds)));

        return DB::transaction(function () use ($role, $normalizedMemberIds, $leaderUserId): GroupRole {
            $lockedRole = GroupRole::query()
                ->whereKey($role->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($normalizedMemberIds !== []) {
                $validMemberCount = GroupMember::query()
                    ->where('group_id', $lockedRole->group_id)
                    ->whereIn('user_id', $normalizedMemberIds)
                    ->count();

                if ($validMemberCount !== count($normalizedMemberIds)) {
                    throw new GroupActionException('All role members must be active members of this group.');
                }
            }

            // Option A invariant: a designated Role Leader must remain a member of the role.
            if ($leaderUserId !== null && ! in_array($leaderUserId, $normalizedMemberIds, true)) {
                throw new GroupActionException('The Role Leader must be a member of the role.');
            }

            $existingMemberIds = $lockedRole->memberships()
                ->pluck('user_id')
                ->map(fn (int|string $id): int => (int) $id)
                ->all();

            $removedUserIds = array_values(array_diff($existingMemberIds, $normalizedMemberIds));

            $lockedRole->leader_user_id = $leaderUserId;
            $lockedRole->save();

            $lockedRole->members()->sync($normalizedMemberIds);

            if ($removedUserIds !== []) {
                TaskAssignment::query()
                    ->whereIn('user_id', $removedUserIds)
                    ->whereHas('task', function ($query) use ($lockedRole): void {
                        $query->where('role_id', $lockedRole->id)
                            ->where('status', '!=', Task::STATUS_COMPLETED);
                    })
                    ->delete();
            }

            return $lockedRole->load(['leader:id,name,email', 'members:id,name,email']);
        });
    }
}
