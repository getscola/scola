<?php

namespace App\Actions\Access;

use App\Exceptions\Access\AccessRequestActionException;
use App\Models\AccessRequest;
use App\Models\Group;
use App\Models\User;
use App\Policies\AccessRequestPolicy;
use Illuminate\Support\Facades\DB;

class RevokeAccessRequestAction
{
    public function __construct(
        private readonly AccessRequestPolicy $policy,
    ) {}

    public function execute(Group $group, AccessRequest $accessRequest, User $actor): AccessRequest
    {
        return DB::transaction(function () use ($group, $accessRequest, $actor): AccessRequest {
            // Lock ordering: Group -> AccessRequest to stay consistent with leave/removal flows.
            $lockedGroup = Group::whereKey($group->id)->lockForUpdate()->firstOrFail();
            $lockedRequest = AccessRequest::whereKey($accessRequest->id)->lockForUpdate()->firstOrFail();

            if ($lockedGroup->isArchived() || (int) $lockedRequest->group_id !== (int) $lockedGroup->id) {
                throw new AccessRequestActionException('Access request is not active in this group.');
            }

            if (! $this->policy->revoke($actor, $lockedRequest)) {
                throw new AccessRequestActionException('You are not authorized to revoke this access request.');
            }

            if (! $lockedRequest->isApproved()) {
                throw new AccessRequestActionException('Only approved access requests can be revoked.');
            }

            $lockedRequest->update([
                'status' => AccessRequest::STATUS_REVOKED,
                'decided_by' => $actor->id,
                'decided_at' => now(),
            ]);

            return $lockedRequest->refresh();
        });
    }
}
