<?php

namespace App\Actions\Groups;

use App\Events\Groups\GroupMemberRemoved;
use App\Exceptions\Groups\GroupActionException;
use App\Models\AccessRequest;
use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RemoveGroupMemberAction
{
    public function __construct(
        private readonly ClearRemovedMemberAssignmentsAction $clearAssignments,
    ) {}

    public function execute(Group $group, User $leader, User $target): void
    {
        DB::transaction(function () use ($group, $leader, $target): void {
            $lockedGroup = Group::whereKey($group->id)->lockForUpdate()->firstOrFail();

            if ($lockedGroup->isArchived()) {
                throw new GroupActionException('Cannot remove members from an archived group.');
            }

            if (! $lockedGroup->isLeader($leader)) {
                throw new GroupActionException('Only the Group Leader can remove members.');
            }

            if ((int) $target->id === (int) $leader->id) {
                throw new GroupActionException('Use leave group instead of removing yourself.');
            }

            if (! $lockedGroup->hasMember($target)) {
                throw new GroupActionException('User is not an active member of this group.');
            }

            $lockedGroup->memberships()->where('user_id', $target->id)->delete();
            AccessRequest::revokeActiveForMember($lockedGroup->id, $target->id, $leader->id);
            $this->clearAssignments->execute($lockedGroup, $target);

            // Dispatch after commit so listeners never observe uncommitted state or fire on rollback.
            DB::afterCommit(fn () => GroupMemberRemoved::dispatch($lockedGroup, $target, 'removed'));
        });
    }
}
