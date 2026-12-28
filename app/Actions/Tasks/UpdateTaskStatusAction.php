<?php

namespace App\Actions\Tasks;

use App\Exceptions\Tasks\TaskActionException;
use App\Models\Task;
use App\Models\User;
use App\Policies\TaskPolicy;
use Illuminate\Support\Facades\DB;

class UpdateTaskStatusAction
{
    public function __construct(
        private readonly TaskPolicy $policy,
    ) {}

    public function execute(Task $task, User $actor, string $targetStatus): Task
    {
        return DB::transaction(function () use ($task, $actor, $targetStatus): Task {
            $lockedTask = Task::query()
                ->with(['project.group', 'assignment'])
                ->lockForUpdate()
                ->findOrFail($task->id);

            if ($lockedTask->status === $targetStatus) {
                throw new TaskActionException('Task is already in the selected status.');
            }

            if ($lockedTask->status === Task::STATUS_COMPLETED) {
                throw new TaskActionException('Completed tasks cannot be moved directly. Reopen the task with a written reason.');
            }

            $allowed = $this->policy->allowedStatusTransitions($actor, $lockedTask);

            if (! in_array($targetStatus, $allowed, true)) {
                throw new TaskActionException('You are not allowed to move this task to the requested status.');
            }

            $lockedTask->status = $targetStatus;
            $lockedTask->save();

            return $lockedTask;
        });
    }
}
