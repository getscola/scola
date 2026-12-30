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

class CreateTaskClarificationAction
{
    public function __construct(
        private readonly TaskPolicy $policy,
        private readonly NotificationDispatcher $notifications,
    ) {}

    public function execute(Group $group, Task $task, User $actor, string $question): TaskClarificationRequest
    {
        $trimmedQuestion = trim($question);

        if ($trimmedQuestion === '') {
            throw new TaskActionException('Clarification question cannot be empty.');
        }

        return DB::transaction(function () use ($group, $task, $actor, $trimmedQuestion): TaskClarificationRequest {
            // Lock ordering: Group -> Task to stay consistent with leave/removal/archive flows.
            $lockedGroup = Group::whereKey($group->id)->lockForUpdate()->firstOrFail();
            $lockedTask = Task::query()
                ->with(['project.group', 'assignment', 'role'])
                ->lockForUpdate()
                ->findOrFail($task->id);

            if ($lockedGroup->isArchived() || ! $lockedGroup->hasMember($actor)) {
                throw new TaskActionException('You must be an active member of this group to ask a clarification question.');
            }

            $project = $lockedTask->project;

            if (! $project instanceof Project || (int) $project->group_id !== (int) $lockedGroup->id) {
                throw new TaskActionException('Task does not belong to this group.');
            }

            if (! $this->policy->askClarification($actor, $lockedTask)) {
                throw new TaskActionException('Only the task assignee can post clarification questions on this task.');
            }

            $clarification = TaskClarificationRequest::create([
                'task_id' => $lockedTask->id,
                'user_id' => $actor->id,
                'question' => $trimmedQuestion,
            ]);

            $this->notifications->dispatch(
                recipients: $this->notifications->groupAndRoleLeaderIds($lockedGroup, $lockedTask->role_id),
                eventType: 'clarification_requested',
                message: "A clarification question was asked on task \"{$lockedTask->title}\".",
                targetUrl: route('groups.tasks.show', [$lockedGroup, $lockedTask]),
                excludeActor: $actor,
            );

            return $clarification;
        });
    }
}
