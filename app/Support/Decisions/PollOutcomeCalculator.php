<?php

namespace App\Support\Decisions;

use App\Models\Poll;

class PollOutcomeCalculator
{
    /**
     * Calculate final poll outcome from per-option vote counts.
     *
     * @param  array<int, int>  $optionCounts  Map of poll_option_id => vote count
     * @return array{total_votes: int, outcome: string, winning_option_id: int|null}
     */
    public static function calculate(string $rule, array $optionCounts): array
    {
        $totalVotes = array_sum($optionCounts);

        if ($totalVotes === 0) {
            return [
                'total_votes' => 0,
                'outcome' => Poll::OUTCOME_NO_DECISION,
                'winning_option_id' => null,
            ];
        }

        arsort($optionCounts);
        $topOptionId = array_key_first($optionCounts);
        $counts = array_values($optionCounts);
        $topCount = $counts[0];
        $secondCount = $counts[1] ?? 0;

        $hasWinner = match ($rule) {
            Poll::RULE_MAJORITY => $topCount > $secondCount && ($topCount * 2) > $totalVotes,
            Poll::RULE_UNANIMOUS => $topCount === $totalVotes,
            default => false,
        };

        return [
            'total_votes' => $totalVotes,
            'outcome' => $hasWinner ? Poll::OUTCOME_WINNER : Poll::OUTCOME_NO_DECISION,
            'winning_option_id' => $hasWinner ? (int) $topOptionId : null,
        ];
    }
}
