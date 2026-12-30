<?php

namespace App\Actions\Decisions;

use App\Models\Election;
use App\Models\Group;
use Illuminate\Support\Facades\DB;

class FinalizeExpiredElectionsAction
{
    public function __construct(
        private readonly CloseElectionAction $closeElectionAction,
    ) {}

    public function execute(?Group $group = null): int
    {
        $query = Election::query()
            ->where('status', Election::STATUS_OPEN)
            ->where('closes_at', '<=', now());

        if ($group !== null) {
            $query->where('group_id', $group->id);
        }

        $expiredElections = $query->get(['id', 'group_id']);
        $closedCount = 0;

        foreach ($expiredElections as $expiredElection) {
            $wasClosed = DB::transaction(function () use ($expiredElection): bool {
                // Consistent lock ordering: Group -> Election.
                Group::whereKey($expiredElection->group_id)->lockForUpdate()->first();
                $lockedElection = Election::whereKey($expiredElection->id)->lockForUpdate()->first();

                if ($lockedElection === null || ! $lockedElection->isOpen() || ! $lockedElection->isExpired()) {
                    return false;
                }

                $this->closeElectionAction->finalizeLocked($lockedElection);

                return true;
            });

            if ($wasClosed) {
                $closedCount++;
            }
        }

        return $closedCount;
    }
}
