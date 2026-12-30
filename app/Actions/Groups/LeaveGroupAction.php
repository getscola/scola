<?php

namespace App\Actions\Groups;

use App\Events\Groups\GroupMemberRemoved;
use App\Exceptions\Groups\GroupActionException;
use App\Models\AccessRequest;
use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LeaveGroupAction
{
    public function __construct(
        private readonly ClearRemovedMemberAssignmentsAction $clearAssignments,
    ) {}

    public function execute(Group $group, User $user): bool
    {
        return DB::transaction(function () use ($group, $user): bool {
            $lockedGroup = Group::whereKey($group->id)->lockForUpdate()->firstOrFail();

            if ($lockedGroup->isArchived() || ! $lockedGroup->hasMember($user)) {
                throw new GroupActionException('You are not an active member of this group.');
            }

            $memberCount = $lockedGroup->memberships()->count();

            if ($lockedGroup->isLeader($user) && $memberCount > 1) {
                throw new GroupActionException('Transfer leadership to another member before leaving the group.');
            }

            $lockedGroup->memberships()->where('user_id', $user->id)->delete();
            AccessRequest::revokeActiveForMember($lockedGroup->id, $user->id);
            $this->clearAssignments->execute($lockedGroup, $user);

            $archived = false;
            if ($memberCount === 1) {
                // Lock ordering: Group is already locked above before mutating its invitations.
                $lockedGroup->update(['archived_at' => now()]);
                $lockedGroup->invitations()
                    ->whereNull('revoked_at')
                    ->update(['revoked_at' => now()]);
                $archived = true;
            }

            // Dispatch after commit so listeners never observe uncommitted state or fire on rollback.
            DB::afterCommit(fn () => GroupMemberRemoved::dispatch($lockedGroup, $user, 'left'));

            return $archived;
        });
    }
}
