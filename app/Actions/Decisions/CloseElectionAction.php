<?php

namespace App\Actions\Decisions;

use App\Exceptions\Decisions\ElectionActionException;
use App\Models\Election;
use App\Models\ElectionCandidate;
use App\Models\ElectionVote;
use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CloseElectionAction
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
                throw new ElectionActionException('Only the election creator or Group Leader can close voting.');
            }

            if (! $lockedElection->isOpen()) {
                throw new ElectionActionException('Only open elections can be closed.');
            }

            return $this->finalizeLocked($lockedElection);
        });
    }

    /**
     * Tally secret votes and transition an already-locked open election to closed.
     * A strict unique highest count sets winner_user_id; ties or zero votes leave it null.
     */
    public function finalizeLocked(Election $lockedElection): Election
    {
        $tallies = ElectionVote::query()
            ->selectRaw('candidate_id, COUNT(*) as vote_count')
            ->where('election_id', $lockedElection->id)
            ->groupBy('candidate_id')
            ->orderByDesc('vote_count')
            ->get();

        $winnerUserId = null;

        if ($tallies->isNotEmpty()) {
            $topVoteCount = (int) $tallies->first()->vote_count;
            $hasTie = $tallies->count() > 1 && (int) $tallies->get(1)->vote_count === $topVoteCount;

            if (! $hasTie && $topVoteCount > 0) {
                $winningCandidate = ElectionCandidate::query()
                    ->where('election_id', $lockedElection->id)
                    ->whereKey($tallies->first()->candidate_id)
                    ->first();

                $winnerUserId = $winningCandidate?->user_id;
            }
        }

        $lockedElection->update([
            'status' => Election::STATUS_CLOSED,
            'closed_at' => now(),
            'winner_user_id' => $winnerUserId,
        ]);

        return $lockedElection->refresh();
    }
}
