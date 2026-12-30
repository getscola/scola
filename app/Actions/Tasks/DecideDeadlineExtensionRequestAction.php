<?php

namespace App\Actions\Tasks;

use App\Exceptions\Tasks\TaskActionException;
use App\Models\DeadlineExtensionRequest;
use App\Models\Group;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Policies\TaskPolicy;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Support\Facades\DB;

class DecideDeadlineExtensionRequestAction
{
    public function __construct(
        private readonly TaskPolicy $policy,
        private readonly NotificationDispatcher $notifications,
    ) {}

    public function execute(
        Group $group,
        DeadlineExtensionRequest $extension,
        User $decider,
        string $decision,
    ): DeadlineExtensionRequest {
        if (! in_array($decision, DeadlineExtensionRequest::DECISIONS, true)) {
            throw new TaskActionException('Invalid deadline extension decision.');
        }

        return DB::transaction(function () use ($group, $extension, $decider, $decision): DeadlineExtensionRequest {
            // Lock ordering: Task -> DeadlineExtensionRequest to avoid deadlocks with concurrent task mutations.
            $lockedTask = Task::query()
                ->with(['project.group', 'assignment', 'role'])
                ->lockForUpdate()
                ->findOrFail($extension->task_id);

            $lockedExtension = DeadlineExtensionRequest::query()
                ->whereKey($extension->id)
                ->lockForUpdate()
                ->firstOrFail();

            $project = $lockedTask->project;
            $taskGroup = $project instanceof Project ? $project->group : null;

            if (
                ! $taskGroup instanceof Group
                || $taskGroup->isArchived()
                || (int) $taskGroup->id !== (int) $group->id
                || (int) $lockedExtension->task_id !== (int) $lockedTask->id
            ) {
                throw new TaskActionException('Deadline extension request is not active in this group.');
            }

            if (! $this->policy->decideDeadlineExtension($decider, $lockedTask)) {
                throw new TaskActionException('You are not authorized to decide this deadline extension request.');
            }

            if (! $lockedExtension->isPending()) {
                throw new TaskActionException('Only pending deadline extension requests can be decided.');
            }

            $lockedExtension->update([
                'status' => $decision,
                'decided_by' => $decider->id,
                'decided_at' => now(),
            ]);

            if ($decision === DeadlineExtensionRequest::STATUS_APPROVED) {
                $lockedTask->due_at = $lockedExtension->proposed_due_at;
                $lockedTask->save();
            }

            $this->notifications->dispatch(
                recipients: (int) $lockedExtension->user_id,
                eventType: 'extension_decided',
                message: "Your deadline extension request for task \"{$lockedTask->title}\" was {$decision}.",
                targetUrl: route('groups.tasks.show', [$group, $lockedTask]),
                excludeActor: $decider,
            );

            return $lockedExtension->refresh();
        });
    }
}
