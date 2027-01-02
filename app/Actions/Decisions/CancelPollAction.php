<?php

namespace App\Actions\Decisions;

use App\Exceptions\Decisions\PollActionException;
use App\Models\Group;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CancelPollAction
{
    public function execute(Group $group, Poll $poll, User $actor): Poll
    {
        return DB::transaction(function () use ($group, $poll, $actor): Poll {
            $lockedGroup = Group::whereKey($group->id)->lockForUpdate()->firstOrFail();

            if ($lockedGroup->isArchived() || ! $lockedGroup->hasMember($actor)) {
                throw new PollActionException('You must be an active member of this group to cancel a poll.');
            }

            $lockedPoll = Poll::whereKey($poll->id)->lockForUpdate()->firstOrFail();

            if ((int) $lockedPoll->group_id !== (int) $lockedGroup->id) {
                throw new PollActionException('Poll does not belong to this group.');
            }

            if ((int) $lockedPoll->created_by !== (int) $actor->id && ! $lockedGroup->isLeader($actor)) {
                throw new PollActionException('Only the poll creator or Group Leader can cancel this poll.');
            }

            if (! $lockedPoll->isOpen()) {
                throw new PollActionException('Only open polls can be cancelled.');
            }

            $lockedPoll->update([
                'status' => Poll::STATUS_CANCELLED,
                'closed_at' => now(),
            ]);

            return $lockedPoll->fresh();
        });
    }
}
