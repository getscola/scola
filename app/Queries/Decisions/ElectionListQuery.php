<?php

namespace App\Queries\Decisions;

use App\Models\Election;
use App\Models\ElectionCandidate;
use App\Models\ElectionVote;
use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ElectionListQuery
{
    /**
     * Build explicit allowlist Inertia props for the group's elections page.
     * Live vote counts and winner details are omitted while nominating or open.
     *
     * @return array<string, mixed>
     */
    public function forGroup(Group $group, User $viewer): array
    {
        $elections = Election::query()
            ->with([
                'creator:id,name,email',
                'winner:id,name,email',
                'candidates.user:id,name,email',
            ])
            ->where('group_id', $group->id)
            ->orderByDesc('created_at')
            ->get();

        $electionIds = $elections->pluck('id')->all();

        $votedElectionIds = $electionIds === []
            ? []
            : ElectionVote::query()
                ->whereIn('election_id', $electionIds)
                ->where('voter_user_id', $viewer->id)
                ->pluck('election_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

        $resultVisibleElectionIds = $elections
            ->filter(fn (Election $election): bool => $election->areResultsVisible())
            ->pluck('id')
            ->all();

        // Secret ballot: only aggregate vote counts for elections whose results are visible.
        $voteCountsByElection = [];

        if ($resultVisibleElectionIds !== []) {
            $rows = DB::table('election_votes')
                ->selectRaw('election_id, candidate_id, COUNT(*) as vote_count')
                ->whereIn('election_id', $resultVisibleElectionIds)
                ->groupBy('election_id', 'candidate_id')
                ->get();

            foreach ($rows as $row) {
                $voteCountsByElection[(int) $row->election_id][(int) $row->candidate_id] = (int) $row->vote_count;
            }
        }

        $members = $group->members()
            ->select('users.id', 'users.name', 'users.email')
            ->orderBy('users.name')
            ->get()
            ->map(function ($member): array {
                /** @var User $member */
                return [
                    'id' => $member->id,
                    'name' => $member->name,
                    'email' => $member->email,
                ];
            })
            ->values()
            ->all();

        $items = $elections
            ->map(function (Election $election) use ($group, $viewer, $votedElectionIds, $voteCountsByElection): array {
                $resultsVisible = $election->areResultsVisible();
                $hasVoted = in_array((int) $election->id, $votedElectionIds, true);
                $isCreator = $election->isCreator($viewer);
                $isLeader = $group->isLeader($viewer);
                $isCandidate = $election->candidates->contains(
                    fn (ElectionCandidate $candidate): bool => (int) $candidate->user_id === (int) $viewer->id,
                );
                $isWinner = $resultsVisible && $election->isWinner($viewer);

                $counts = $voteCountsByElection[(int) $election->id] ?? [];

                $candidates = $election->candidates
                    ->map(function (ElectionCandidate $candidate) use ($resultsVisible, $counts): array {
                        $data = [
                            'id' => $candidate->id,
                            'user_id' => $candidate->user_id,
                            'name' => $candidate->user?->name,
                            'email' => $candidate->user?->email,
                            'consented' => $candidate->consented,
                        ];

                        if ($resultsVisible) {
                            $data['vote_count'] = $counts[(int) $candidate->id] ?? 0;
                        }

                        return $data;
                    })
                    ->values()
                    ->all();

                $payload = [
                    'id' => $election->id,
                    'status' => $election->status,
                    'closes_at' => $election->closes_at?->toIso8601String(),
                    'closed_at' => $election->closed_at?->toIso8601String(),
                    'created_at' => $election->created_at?->toIso8601String(),
                    'updated_at' => $election->updated_at?->toIso8601String(),
                    'created_by' => $election->creator ? [
                        'id' => $election->creator->id,
                        'name' => $election->creator->name,
                        'email' => $election->creator->email,
                    ] : null,
                    'has_voted' => $hasVoted,
                    'is_creator' => $isCreator,
                    'is_candidate' => $isCandidate,
                    'is_winner' => $isWinner,
                    'candidates' => $candidates,
                    'can' => [
                        'nominate' => $election->isNominating(),
                        'consent' => $election->isNominating() && $isCandidate,
                        'open' => $election->isNominating() && ($isCreator || $isLeader),
                        'vote' => $election->isOpen() && ! $hasVoted && ! $election->isExpired(),
                        'close' => $election->isOpen() && ($isCreator || $isLeader),
                        'respond' => $election->isClosed() && $isWinner,
                    ],
                ];

                if ($resultsVisible) {
                    $payload['winner'] = $election->winner ? [
                        'id' => $election->winner->id,
                        'name' => $election->winner->name,
                        'email' => $election->winner->email,
                    ] : null;
                    $payload['total_votes'] = array_sum($counts);
                }

                return $payload;
            })
            ->values()
            ->all();

        return [
            'group' => [
                'public_id' => $group->public_id,
                'name' => $group->name,
                'leader_user_id' => $group->leader_user_id,
            ],
            'members' => $members,
            'elections' => $items,
        ];
    }
}
