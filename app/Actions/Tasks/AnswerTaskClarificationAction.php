<?php

namespace App\Actions\Tasks;

use App\Exceptions\Tasks\TaskActionException;
use App\Models\Group;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskClarificationRequest;
use App\Models\User;
use App\Policies\TaskPolicy;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Support\Facades\DB;

class AnswerTaskClarificationAction
{
    public function __construct(
        private readonly TaskPolicy $policy,
        private readonly NotificationDispatcher $notifications,
    ) {}

    public function execute(
        Group $group,
        TaskClarificationRequest $clarification,
        User $actor,
        string $answer,
    ): TaskClarificationRequest {
        $trimmedAnswer = trim($answer);

        if ($trimmedAnswer === '') {
            throw new TaskActionException('Clarification answer cannot be empty.');
        }

        return DB::transaction(function () use ($group, $clarification, $actor, $trimmedAnswer): TaskClarificationRequest {
            // Lock ordering: Group -> Task -> TaskClarificationRequest to serialize with leave/removal/archive flows.
            $lockedGroup = Group::whereKey($group->id)->lockForUpdate()->firstOrFail();
            $lockedTask = Task::query()
                ->with(['project.group', 'assignment', 'role'])
                ->lockForUpdate()
                ->findOrFail($clarification->task_id);
            $lockedClarification = TaskClarificationRequest::query()
                ->lockForUpdate()
                ->findOrFail($clarification->id);

            if ($lockedGroup->isArchived() || ! $lockedGroup->hasMember($actor)) {
                throw new TaskActionException('You must be an active member of this group to answer clarification questions.');
            }

            $project = $lockedTask->project;

            if (! $project instanceof Project
                || (int) $project->group_id !== (int) $lockedGroup->id
                || (int) $lockedClarification->task_id !== (int) $lockedTask->id) {
                throw new TaskActionException('Clarification request does not belong to this group.');
            }

            if (! $this->policy->answerClarification($actor, $lockedTask)) {
                throw new TaskActionException('You are not authorized to answer clarification questions for this task.');
            }

            if ($lockedClarification->isAnswered()) {
                throw new TaskActionException('This clarification question has already been answered.');
            }

            $lockedClarification->update([
                'answer' => $trimmedAnswer,
                'answered_by' => $actor->id,
                'answered_at' => now(),
            ]);

            $this->notifications->dispatch(
                recipients: (int) $lockedClarification->user_id,
                eventType: 'clarification_answered',
                message: "Your clarification question on task \"{$lockedTask->title}\" was answered.",
                targetUrl: route('groups.tasks.show', [$lockedGroup, $lockedTask]),
                excludeActor: $actor,
            );

            return $lockedClarification->refresh();
        });
    }
}
