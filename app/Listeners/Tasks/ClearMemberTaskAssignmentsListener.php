<?php

namespace App\Listeners\Tasks;

use App\Events\Groups\GroupMemberRemoved;
use App\Models\GroupRole;
use App\Models\GroupRoleMember;
use App\Models\Task;
use App\Models\TaskAssignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ClearMemberTaskAssignmentsListener
{
    public function handle(GroupMemberRemoved $event): void
    {
        $groupId = $event->group->id;
        $userId = $event->user->id;

        DB::transaction(function () use ($groupId, $userId): void {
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
        });
    }
}
