<?php

namespace App\Http\Controllers\Tasks;

use App\Actions\Tasks\AnswerTaskClarificationAction;
use App\Actions\Tasks\CreateTaskClarificationAction;
use App\Exceptions\Tasks\TaskActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tasks\AnswerTaskClarificationRequest;
use App\Http\Requests\Tasks\StoreTaskClarificationRequest;
use App\Models\Group;
use App\Models\Task;
use App\Models\TaskClarificationRequest;
use Illuminate\Http\RedirectResponse;

class TaskClarificationController extends Controller
{
    public function store(
        StoreTaskClarificationRequest $request,
        Group $group,
        Task $task,
        CreateTaskClarificationAction $action,
    ): RedirectResponse {
        try {
            $action->execute($group, $task, $request->user(), $request->validated('question'));
        } catch (TaskActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Clarification question posted.');
    }

    public function answer(
        AnswerTaskClarificationRequest $request,
        Group $group,
        TaskClarificationRequest $clarification,
        AnswerTaskClarificationAction $action,
    ): RedirectResponse {
        try {
            $action->execute($group, $clarification, $request->user(), $request->validated('answer'));
        } catch (TaskActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Clarification answer posted.');
    }
}
