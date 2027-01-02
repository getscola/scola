<?php

namespace App\Http\Controllers\Tasks;

use App\Actions\Tasks\CreateDeadlineExtensionRequestAction;
use App\Actions\Tasks\DecideDeadlineExtensionRequestAction;
use App\Exceptions\Tasks\TaskActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tasks\DecideDeadlineExtensionRequest;
use App\Http\Requests\Tasks\StoreDeadlineExtensionRequest;
use App\Models\DeadlineExtensionRequest;
use App\Models\Group;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;

class DeadlineExtensionController extends Controller
{
    public function store(
        StoreDeadlineExtensionRequest $request,
        Group $group,
        Task $task,
        CreateDeadlineExtensionRequestAction $action,
    ): RedirectResponse {
        try {
            $action->execute($task, $request->user(), $request->validated());
        } catch (TaskActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Deadline extension request submitted.');
    }

    public function decide(
        DecideDeadlineExtensionRequest $request,
        Group $group,
        DeadlineExtensionRequest $extension,
        DecideDeadlineExtensionRequestAction $action,
    ): RedirectResponse {
        try {
            $decision = $request->validated('status');
            $action->execute($group, $extension, $request->user(), $decision);
        } catch (TaskActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $message = $decision === DeadlineExtensionRequest::STATUS_APPROVED
            ? 'Deadline extension request approved.'
            : 'Deadline extension request rejected.';

        return back()->with('success', $message);
    }
}
