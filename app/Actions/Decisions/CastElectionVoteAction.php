<?php

namespace App\Actions\Decisions;

use App\Exceptions\Decisions\ElectionActionException;
use App\Models\Election;
use App\Models\ElectionCandidate;
use App\Models\ElectionVote;
use App\Models\Group;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class CastElectionVoteAction
{
    public function __construct(
        private readonly CloseElectionAction $closeElectionAction,
    ) {}

    public function execute(Group $group, Election $election, User $voter, int $candidateId): ElectionVote
    {
        $result = DB::transaction(function () use ($group, $election, $voter, $candidateId): ?ElectionVote {
            $lockedGroup = Group::whereKey($group->id)->lockForUpdate()->firstOrFail();
            $lockedElection = Election::whereKey($election->id)->lockForUpdate()->firstOrFail();

            if ($lockedGroup->isArchived() || (int) $lockedElection->group_id !== (int) $lockedGroup->id) {
                throw new ElectionActionException('Election is not active in this group.');
            }

            if (! $lockedGroup->hasMember($voter)) {
                throw new ElectionActionException('Only active group members can vote in this election.');
            }

            if ($lockedElection->isOpen() && $lockedElection->isExpired()) {
                // Return null so the enclosing transaction commits the close before rejecting the vote.
                $this->closeElectionAction->finalizeLocked($lockedElection);

                return null;
            }

            if (! $lockedElection->isOpen()) {
                throw new ElectionActionException('Votes can only be cast while the election is open.');
            }

            $candidate = ElectionCandidate::query()
                ->where('election_id', $lockedElection->id)
                ->whereKey($candidateId)
                ->where('consented', true)
                ->first();

            if ($candidate === null) {
                throw new ElectionActionException('Selected candidate is not eligible for voting in this election.');
            }

            $alreadyVoted = ElectionVote::query()
                ->where('election_id', $lockedElection->id)
                ->where('voter_user_id', $voter->id)
                ->exists();

            if ($alreadyVoted) {
                throw new ElectionActionException('You have already cast your vote in this election.');
            }

            try {
                return ElectionVote::create([
                    'election_id' => $lockedElection->id,
                    'candidate_id' => $candidate->id,
                    'voter_user_id' => $voter->id,
                ]);
            } catch (QueryException $exception) {
                throw new ElectionActionException('You have already cast your vote in this election.', previous: $exception);
            }
        });

        if ($result === null) {
            throw new ElectionActionException('This election has expired and has been closed.');
        }

        return $result;
    }
}
