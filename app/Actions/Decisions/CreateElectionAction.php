<?php

namespace App\Actions\Decisions;

use App\Exceptions\Decisions\ElectionActionException;
use App\Models\Election;
use App\Models\Group;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class CreateElectionAction
{
    public function execute(Group $group, User $creator, CarbonInterface $closesAt): Election
    {
        return DB::transaction(function () use ($group, $creator, $closesAt): Election {
            $lockedGroup = Group::whereKey($group->id)->lockForUpdate()->firstOrFail();

            if ($lockedGroup->isArchived()) {
                throw new ElectionActionException('Cannot start an election in an archived group.');
            }

            if (! $lockedGroup->hasMember($creator)) {
                throw new ElectionActionException('Only active group members can start an election.');
            }

            if ($closesAt->lessThanOrEqualTo(now())) {
                throw new ElectionActionException('Election closing time must be in the future.');
            }

            return Election::create([
                'group_id' => $lockedGroup->id,
                'created_by' => $creator->id,
                'status' => Election::STATUS_NOMINATING,
                'closes_at' => $closesAt,
            ]);
        });
    }
}
