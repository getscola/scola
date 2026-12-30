<?php

namespace App\Actions\Decisions;

use App\Exceptions\Decisions\PollActionException;
use App\Models\Group;
use App\Models\Poll;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class CreatePollAction
{
    /**
     * @param  array<int, string>  $options
     */
    public function execute(
        Group $group,
        User $creator,
        string $question,
        string $rule,
        array $options,
        CarbonInterface $closesAt,
    ): Poll {
        return DB::transaction(function () use ($group, $creator, $question, $rule, $options, $closesAt): Poll {
            $lockedGroup = Group::whereKey($group->id)->lockForUpdate()->firstOrFail();

            if ($lockedGroup->isArchived() || ! $lockedGroup->hasMember($creator)) {
                throw new PollActionException('You must be an active member of this group to create a poll.');
            }

            $trimmedQuestion = trim($question);
            if ($trimmedQuestion === '') {
                throw new PollActionException('A poll question is required.');
            }

            if (! in_array($rule, Poll::RULES, true)) {
                throw new PollActionException('Invalid poll agreement rule.');
            }

            if (! $closesAt->isFuture()) {
                throw new PollActionException('The poll closing time must be in the future.');
            }

            $distinctOptions = $this->normalizeOptions($options);
            if (count($distinctOptions) < 2) {
                throw new PollActionException('A poll must have at least two distinct options.');
            }

            $poll = Poll::create([
                'group_id' => $lockedGroup->id,
                'created_by' => $creator->id,
                'question' => $trimmedQuestion,
                'rule' => $rule,
                'status' => Poll::STATUS_OPEN,
                'closes_at' => $closesAt,
            ]);

            foreach ($distinctOptions as $label) {
                $poll->options()->create(['label' => $label]);
            }

            return $poll->load('options');
        });
    }

    /**
     * @param  array<int, string>  $options
     * @return array<int, string>
     */
    private function normalizeOptions(array $options): array
    {
        $seen = [];
        $normalized = [];

        foreach ($options as $option) {
            $label = trim($option);
            if ($label === '') {
                continue;
            }

            $key = mb_strtolower($label);
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $normalized[] = $label;
        }

        return $normalized;
    }
}
