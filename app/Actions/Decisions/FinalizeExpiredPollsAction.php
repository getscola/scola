<?php

namespace App\Actions\Decisions;

use App\Models\Group;
use App\Models\Poll;
use Illuminate\Support\Facades\DB;

class FinalizeExpiredPollsAction
{
    public function execute(Group $group): int
    {
        return DB::transaction(function () use ($group): int {
            $now = now();

            $expiredIds = Poll::query()
                ->where('group_id', $group->id)
                ->where('status', Poll::STATUS_OPEN)
                ->where('closes_at', '<=', $now)
                ->lockForUpdate()
                ->pluck('id');

            if ($expiredIds->isEmpty()) {
                return 0;
            }

            return Poll::query()
                ->whereIn('id', $expiredIds)
                ->update([
                    'status' => Poll::STATUS_CLOSED,
                    'closed_at' => $now,
                    'updated_at' => $now,
                ]);
        });
    }
}
