<?php

namespace App\Actions\Decisions;

use App\Actions\Groups\TransferGroupLeadershipAction;
use App\Exceptions\Decisions\ElectionActionException;
use App\Models\Election;
use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RespondToElectionAction
{
    public function __construct(
        private readonly TransferGroupLeadershipAction $transferGroupLeadershipAction,
    ) {}

    public function execute(Group $group, Election $election, User $actor, string $decision): Election
    {
        if (! in_array($decision, Election::RESPONSES, true)) {
            throw new ElectionActionException('Invalid election response.');
        }

        return DB::transaction(function () use ($group, $election, $actor, $decision): Election {
            $lockedGroup = Group::whereKey($group->id)->lockForUpdate()->firstOrFail();
            $lockedElection = Election::whereKey($election->id)->lockForUpdate()->firstOrFail();

            if ($lockedGroup->isArchived() || (int) $lockedElection->group_id !== (int) $lockedGroup->id) {
                throw new ElectionActionException('Election is not active in this group.');
            }

            if (! $lockedElection->isClosed()) {
                throw new ElectionActionException('Only closed elections can be responded to.');
            }

            if (! $lockedElection->isWinner($actor) || ! $lockedGroup->hasMember($actor)) {
                throw new ElectionActionException('Only the election winner can accept or decline the result.');
            }

            if ($decision === Election::RESPONSE_DECLINE) {
                $lockedElection->update(['status' => Election::STATUS_DECLINED]);

                return $lockedElection->refresh();
            }

            // If the incumbent Group Leader won re-election, keep leadership unchanged
            // to avoid TransferGroupLeadershipAction rejecting a self-transfer.
            if ((int) $lockedGroup->leader_user_id !== (int) $actor->id) {
                $currentLeader = User::findOrFail($lockedGroup->leader_user_id);
                $this->transferGroupLeadershipAction->execute($lockedGroup, $currentLeader, $actor);
            }

            $lockedElection->update(['status' => Election::STATUS_ACCEPTED]);

            return $lockedElection->refresh();
        });
    }
}
