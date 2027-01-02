<?php

namespace App\Actions\Decisions;

use App\Exceptions\Decisions\ElectionActionException;
use App\Models\Election;
use App\Models\ElectionCandidate;
use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RespondCandidateConsentAction
{
    public function execute(Group $group, Election $election, User $actor, bool $consented): ElectionCandidate
    {
        return DB::transaction(function () use ($group, $election, $actor, $consented): ElectionCandidate {
            $lockedGroup = Group::whereKey($group->id)->lockForUpdate()->firstOrFail();
            $lockedElection = Election::whereKey($election->id)->lockForUpdate()->firstOrFail();

            if ($lockedGroup->isArchived() || (int) $lockedElection->group_id !== (int) $lockedGroup->id) {
                throw new ElectionActionException('Election is not active in this group.');
            }

            if (! $lockedGroup->hasMember($actor)) {
                throw new ElectionActionException('Only active group members can respond to a nomination.');
            }

            if (! $lockedElection->isNominating()) {
                throw new ElectionActionException('Candidate consent can only be updated while the election is nominating.');
            }

            $candidate = ElectionCandidate::query()
                ->where('election_id', $lockedElection->id)
                ->where('user_id', $actor->id)
                ->lockForUpdate()
                ->first();

            if ($candidate === null) {
                throw new ElectionActionException('You have not been nominated in this election.');
            }

            $candidate->update(['consented' => $consented]);

            return $candidate->refresh();
        });
    }
}
