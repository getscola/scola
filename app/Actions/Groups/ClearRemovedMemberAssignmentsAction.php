<?php

namespace App\Actions\Groups;

use App\Models\Group;
use App\Models\GroupRole;
use App\Models\GroupRoleMember;
use App\Models\Task;
use App\Models\TaskAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ClearRemovedMemberAssignmentsAction
{
    /**
     * Clear a removed or departing member's task and role references inside the caller's transaction.
     */
    public function execute(Group $group, User $user): void
    {
        $groupId = $group->id;
        $userId = $user->id;

        Task::query()
            ->whereHas('project', fn (Builder $q) => $q->where('group_id', $groupId))
            ->where('reviewer_user_id', $userId)
            ->update(['reviewer_user_id' => null]);

        TaskAssignment::query()
            ->where('user_id', $userId)
            ->whereHas('task', function (Builder $q) use ($groupId): void {
                $q->where('status', '!=', Task::STATUS_COMPLETED)
                    ->whereHas('project', fn (Builder $pq) => $pq->where('group_id', $groupId));
            })
            ->delete();

        GroupRole::query()
            ->where('group_id', $groupId)
            ->where('leader_user_id', $userId)
            ->update(['leader_user_id' => null]);

        GroupRoleMember::query()
            ->where('user_id', $userId)
            ->whereHas('role', fn (Builder $q) => $q->where('group_id', $groupId))
            ->delete();
    }
}
