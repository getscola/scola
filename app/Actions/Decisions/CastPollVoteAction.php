<?php

namespace App\Actions\Decisions;

use App\Exceptions\Decisions\PollActionException;
use App\Models\Group;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollVote;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class CastPollVoteAction
{
    public function execute(Group $group, Poll $poll, PollOption $option, User $voter): PollVote
    {
        $expiredMessage = null;

        /** @var PollVote|null $vote */
        $vote = DB::transaction(function () use ($group, $poll, $option, $voter, &$expiredMessage): ?PollVote {
            $lockedGroup = Group::whereKey($group->id)->lockForUpdate()->firstOrFail();

            if ($lockedGroup->isArchived() || ! $lockedGroup->hasMember($voter)) {
                throw new PollActionException('You must be an active member of this group to vote.');
            }

            $lockedPoll = Poll::whereKey($poll->id)->lockForUpdate()->firstOrFail();

            if ((int) $lockedPoll->group_id !== (int) $lockedGroup->id) {
                throw new PollActionException('Poll does not belong to this group.');
            }

            if ($lockedPoll->isOpen() && $lockedPoll->hasExpired()) {
                // Persist expiration before throwing outside the transaction so rollback does not reopen the poll.
                $lockedPoll->update([
                    'status' => Poll::STATUS_CLOSED,
                    'closed_at' => now(),
                ]);
                $expiredMessage = 'This poll has closed and can no longer accept votes.';

                return null;
            }

            if (! $lockedPoll->isOpen()) {
                throw new PollActionException('This poll is no longer accepting votes.');
            }

            if ((int) $option->poll_id !== (int) $lockedPoll->id) {
                throw new PollActionException('The selected option does not belong to this poll.');
            }

            $alreadyVoted = PollVote::query()
                ->where('poll_id', $lockedPoll->id)
                ->where('user_id', $voter->id)
                ->exists();

            if ($alreadyVoted) {
                throw new PollActionException('You have already voted in this poll.');
            }

            try {
                return PollVote::create([
                    'poll_id' => $lockedPoll->id,
                    'poll_option_id' => $option->id,
                    'user_id' => $voter->id,
                ]);
            } catch (UniqueConstraintViolationException|QueryException $exception) {
                if ($this->isUniqueConstraintViolation($exception)) {
                    throw new PollActionException('You have already voted in this poll.');
                }

                throw $exception;
            }
        });

        if ($expiredMessage !== null) {
            throw new PollActionException($expiredMessage);
        }

        if ($vote === null) {
            throw new PollActionException('Unable to record vote.');
        }

        return $vote;
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        if ($exception instanceof UniqueConstraintViolationException) {
            return true;
        }

        $sqlState = $exception->errorInfo[0] ?? null;

        return in_array($sqlState, ['23000', '23505'], true);
    }
}
