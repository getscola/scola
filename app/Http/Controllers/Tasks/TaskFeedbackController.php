<?php

namespace App\Http\Controllers\Tasks;

use App\Actions\Tasks\SubmitTaskFeedbackAction;
use App\Exceptions\Tasks\TaskActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tasks\StoreTaskFeedbackRequest;
use App\Models\Group;
use App\Models\Task;
use App\Models\TaskFeedback;
use Illuminate\Http\RedirectResponse;

class TaskFeedbackController extends Controller
{
    public function store(
        StoreTaskFeedbackRequest $request,
        Group $group,
        Task $task,
        SubmitTaskFeedbackAction $action,
    ): RedirectResponse {
        $actionType = $request->validated('action_type');

        try {
            $action->execute(
                $task,
                $request->user(),
                $actionType,
                $request->validated('body'),
            );
        } catch (TaskActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $message = match ($actionType) {
            TaskFeedback::ACTION_APPROVE => 'Task approved and marked completed.',
            TaskFeedback::ACTION_REQUEST_CHANGES => 'Changes requested and task returned to In Progress.',
            TaskFeedback::ACTION_REOPEN => 'Task reopened and returned to In Progress.',
            default => 'Feedback note added.',
        };

        return back()->with('success', $message);
    }
}
