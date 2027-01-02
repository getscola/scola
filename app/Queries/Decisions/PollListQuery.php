<?php

namespace App\Queries\Decisions;

use App\Models\Group;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollVote;
use App\Models\User;
use App\Support\Decisions\PollOutcomeCalculator;
use Illuminate\Support\Facades\DB;

class PollListQuery
{
    /**
     * Build privacy-safe poll list props for a group.
     * Vote counts are only queried and included for closed polls.
     *
     * @return array<string, mixed>
     */
    public function forGroup(Group $group, User $viewer): array
    {
        $polls = Poll::query()
            ->with([
                'creator:id,name',
                'options' => fn ($query) => $query->select('id', 'poll_id', 'label')->orderBy('id'),
            ])
            ->where('group_id', $group->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $pollIds = $polls->pluck('id')->all();

        $votedPollIds = $pollIds === []
            ? []
            : PollVote::query()
                ->whereIn('poll_id', $pollIds)
                ->where('user_id', $viewer->id)
                ->pluck('poll_id')
                ->map(fn ($id): int => (int) $id)
                ->flip()
                ->all();

        $closedPollIds = $polls
            ->filter(fn (Poll $poll): bool => $poll->isClosed())
            ->pluck('id')
            ->all();

        // Secret ballot invariant: only aggregate votes for closed polls.
        $countsByPoll = [];
        if ($closedPollIds !== []) {
            $rows = DB::table('poll_votes')
                ->selectRaw('poll_id, poll_option_id, COUNT(*) as aggregate')
                ->whereIn('poll_id', $closedPollIds)
                ->groupBy('poll_id', 'poll_option_id')
                ->get();

            foreach ($rows as $row) {
                $countsByPoll[(int) $row->poll_id][(int) $row->poll_option_id] = (int) $row->aggregate;
            }
        }

        $isGroupLeader = $group->isLeader($viewer);

        $serializedPolls = $polls->map(function (Poll $poll) use ($viewer, $isGroupLeader, $votedPollIds, $countsByPoll): array {
            $base = [
                'id' => $poll->id,
                'question' => $poll->question,
                'rule' => $poll->rule,
                'status' => $poll->status,
                'closes_at' => $poll->closes_at?->toIso8601String(),
                'closed_at' => $poll->closed_at?->toIso8601String(),
                'created_at' => $poll->created_at?->toIso8601String(),
                'creator' => $poll->creator ? [
                    'id' => $poll->creator->id,
                    'name' => $poll->creator->name,
                ] : null,
                'can_manage' => $isGroupLeader || (int) $poll->created_by === (int) $viewer->id,
                'has_voted' => isset($votedPollIds[(int) $poll->id]),
            ];

            if (! $poll->isClosed()) {
                $base['options'] = $poll->options
                    ->map(fn (PollOption $option): array => [
                        'id' => $option->id,
                        'label' => $option->label,
                    ])
                    ->values()
                    ->all();

                return $base;
            }

            $pollCounts = [];
            $options = $poll->options
                ->map(function (PollOption $option) use ($poll, $countsByPoll, &$pollCounts): array {
                    $count = $countsByPoll[(int) $poll->id][(int) $option->id] ?? 0;
                    $pollCounts[(int) $option->id] = $count;

                    return [
                        'id' => $option->id,
                        'label' => $option->label,
                        'votes_count' => $count,
                    ];
                })
                ->values()
                ->all();

            $outcome = PollOutcomeCalculator::calculate($poll->rule, $pollCounts);

            $base['options'] = $options;
            $base['total_votes'] = $outcome['total_votes'];
            $base['outcome'] = $outcome['outcome'];
            $base['winning_option_id'] = $outcome['winning_option_id'];

            return $base;
        })->values()->all();

        return [
            'group' => [
                'public_id' => $group->public_id,
                'name' => $group->name,
                'leader_user_id' => $group->leader_user_id,
            ],
            'polls' => $serializedPolls,
        ];
    }
}
