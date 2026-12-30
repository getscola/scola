<?php

namespace App\Actions\Tasks;

use App\Exceptions\Tasks\TaskActionException;
use App\Models\Task;
use App\Models\TaskFeedback;
use App\Models\User;
use App\Policies\TaskPolicy;
use Illuminate\Support\Facades\DB;

class SubmitTaskFeedbackAction
{
    public function __construct(
        private readonly TaskPolicy $policy,
    ) {}

    public function execute(Task $task, User $actor, string $actionType, string $body): TaskFeedback
    {
        return DB::transaction(function () use ($task, $actor, $actionType, $body): TaskFeedback {
            $lockedTask = Task::query()
                ->with(['project.group', 'assignment', 'role'])
                ->lockForUpdate()
                ->findOrFail($task->id);

            if (! $this->policy->canReview($actor, $lockedTask)) {
                throw new TaskActionException('You are not allowed to review or reopen this task.');
            }

            if (! in_array($actionType, TaskFeedback::ACTION_TYPES, true)) {
                throw new TaskActionException('Invalid feedback action type.');
            }

            $trimmedBody = trim($body);

            if ($trimmedBody === '') {
                $message = $actionType === TaskFeedback::ACTION_REOPEN
                    ? 'A written reason is required to reopen a completed task.'
                    : 'A written feedback note is required.';

                throw new TaskActionException($message);
            }

            match ($actionType) {
                TaskFeedback::ACTION_NOTE => null,
                TaskFeedback::ACTION_APPROVE => $this->transitionToCompleted($lockedTask),
                TaskFeedback::ACTION_REQUEST_CHANGES => $this->transitionForChanges($lockedTask),
                TaskFeedback::ACTION_REOPEN => $this->transitionForReopen($lockedTask),
            };

            return TaskFeedback::create([
                'task_id' => $lockedTask->id,
                'user_id' => $actor->id,
                'action_type' => $actionType,
                'body' => $trimmedBody,
            ]);
        });
    }

    private function transitionToCompleted(Task $task): void
    {
        if ($task->status !== Task::STATUS_FOR_REVIEW) {
            throw new TaskActionException('Only tasks in For Review can be approved.');
        }

        $task->status = Task::STATUS_COMPLETED;
        $task->save();
    }

    private function transitionForChanges(Task $task): void
    {
        if ($task->status !== Task::STATUS_FOR_REVIEW) {
            throw new TaskActionException('Only tasks in For Review can have changes requested.');
        }

        $task->status = Task::STATUS_IN_PROGRESS;
        $task->save();
    }

    private function transitionForReopen(Task $task): void
    {
        if ($task->status !== Task::STATUS_COMPLETED) {
            throw new TaskActionException('Only completed tasks can be reopened.');
        }

        $task->status = Task::STATUS_IN_PROGRESS;
        $task->save();
    }
}
