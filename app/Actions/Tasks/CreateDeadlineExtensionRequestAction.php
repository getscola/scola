<?php

namespace App\Actions\Tasks;

use App\Exceptions\Tasks\TaskActionException;
use App\Models\DeadlineExtensionRequest;
use App\Models\Group;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Policies\TaskPolicy;
use Illuminate\Support\Facades\DB;

class CreateDeadlineExtensionRequestAction
{
    public function __construct(
        private readonly TaskPolicy $policy,
    ) {}

    /**
     * Create a pending deadline extension request for a task assigned to the actor.
     *
     * @param  array{proposed_due_at: string, reason: string}  $data
     */
    public function execute(Task $task, User $actor, array $data): DeadlineExtensionRequest
    {
        return DB::transaction(function () use ($task, $actor, $data): DeadlineExtensionRequest {
            $lockedTask = Task::query()
                ->with(['project.group', 'assignment'])
                ->lockForUpdate()
                ->findOrFail($task->id);

            $project = $lockedTask->project;
            $group = $project instanceof Project ? $project->group : null;

            if (! $group instanceof Group || $group->isArchived()) {
                throw new TaskActionException('Deadline extensions cannot be requested in an archived group.');
            }

            if (! $this->policy->requestDeadlineExtension($actor, $lockedTask)) {
                throw new TaskActionException('Only the assigned member can request a deadline extension.');
            }

            if ($lockedTask->status === Task::STATUS_COMPLETED) {
                throw new TaskActionException('Deadline extensions cannot be requested for completed tasks.');
            }

            $reason = trim($data['reason']);

            if ($reason === '') {
                throw new TaskActionException('A reason is required to request a deadline extension.');
            }

            return DeadlineExtensionRequest::create([
                'task_id' => $lockedTask->id,
                'user_id' => $actor->id,
                'proposed_due_at' => $data['proposed_due_at'],
                'reason' => $reason,
                'status' => DeadlineExtensionRequest::STATUS_PENDING,
            ]);
        });
    }
}
