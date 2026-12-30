<?php

namespace App\Actions\Decisions;

use App\Exceptions\Decisions\ElectionActionException;
use App\Models\Election;
use App\Models\ElectionCandidate;
use App\Models\Group;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class NominateElectionCandidateAction
{
    public function execute(Group $group, Election $election, User $actor, User $candidateUser): ElectionCandidate
    {
        return DB::transaction(function () use ($group, $election, $actor, $candidateUser): ElectionCandidate {
            $lockedGroup = Group::whereKey($group->id)->lockForUpdate()->firstOrFail();
            $lockedElection = Election::whereKey($election->id)->lockForUpdate()->firstOrFail();

            if ($lockedGroup->isArchived() || (int) $lockedElection->group_id !== (int) $lockedGroup->id) {
                throw new ElectionActionException('Election is not active in this group.');
            }

            if (! $lockedGroup->hasMember($actor)) {
                throw new ElectionActionException('Only active group members can nominate candidates.');
            }

            if (! $lockedElection->isNominating()) {
                throw new ElectionActionException('Candidates can only be nominated while the election is nominating.');
            }

            if (! $lockedGroup->hasMember($candidateUser)) {
                throw new ElectionActionException('Only active group members can be nominated.');
            }

            $alreadyNominated = ElectionCandidate::query()
                ->where('election_id', $lockedElection->id)
                ->where('user_id', $candidateUser->id)
                ->exists();

            if ($alreadyNominated) {
                throw new ElectionActionException('This member has already been nominated.');
            }

            try {
                return ElectionCandidate::create([
                    'election_id' => $lockedElection->id,
                    'user_id' => $candidateUser->id,
                    'consented' => false,
                ]);
            } catch (QueryException $exception) {
                throw new ElectionActionException('This member has already been nominated.', previous: $exception);
            }
        });
    }
}
