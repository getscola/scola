<?php

namespace App\Actions\Decisions;

use App\Exceptions\Decisions\ElectionActionException;
use App\Models\Election;
use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OpenElectionAction
{
    public function execute(Group $group, Election $election, User $actor): Election
    {
        return DB::transaction(function () use ($group, $election, $actor): Election {
            $lockedGroup = Group::whereKey($group->id)->lockForUpdate()->firstOrFail();
            $lockedElection = Election::whereKey($election->id)->lockForUpdate()->firstOrFail();

            if ($lockedGroup->isArchived() || (int) $lockedElection->group_id !== (int) $lockedGroup->id) {
                throw new ElectionActionException('Election is not active in this group.');
            }

            if (! $lockedGroup->hasMember($actor) || (! $lockedElection->isCreator($actor) && ! $lockedGroup->isLeader($actor))) {
                throw new ElectionActionException('Only the election creator or Group Leader can open voting.');
            }

            if (! $lockedElection->isNominating()) {
                throw new ElectionActionException('Only elections in the nominating phase can be opened.');
            }

            if ($lockedElection->isExpired()) {
                throw new ElectionActionException('Cannot open an election whose closing time has already passed.');
            }

            $hasConsentedCandidate = $lockedElection->candidates()
                ->where('consented', true)
                ->exists();

            if (! $hasConsentedCandidate) {
                throw new ElectionActionException('At least one consented candidate is required before opening voting.');
            }

            $lockedElection->update(['status' => Election::STATUS_OPEN]);

            return $lockedElection->refresh();
        });
    }
}
