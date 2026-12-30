<?php

namespace App\Http\Controllers\Tasks;

use App\Actions\Tasks\UploadTaskSubmissionAction;
use App\Exceptions\Tasks\TaskActionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tasks\StoreTaskSubmissionRequest;
use App\Models\Group;
use App\Models\Task;
use App\Models\TaskSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class TaskSubmissionController extends Controller
{
    public function store(
        StoreTaskSubmissionRequest $request,
        Group $group,
        Task $task,
        UploadTaskSubmissionAction $action,
    ): RedirectResponse {
        try {
            $submissions = $action->execute(
                $task,
                $request->user(),
                array_values($request->file('files', [])),
            );
        } catch (TaskActionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $version = $submissions->first()?->version;

        return back()->with('success', $version
            ? "Submission version {$version} uploaded."
            : 'Submission uploaded.');
    }

    public function download(Group $group, TaskSubmission $submission): RedirectResponse
    {
        $submission->loadMissing(['task.project.group', 'task.assignment', 'task.role']);
        $task = $submission->task;

        if (! $task || (int) $task->project?->group_id !== (int) $group->id) {
            abort(404);
        }

        Gate::authorize('view', $task);

        $safeDownloadName = str_replace(['"', "\r", "\n", '\\', '/'], '_', basename($submission->original_name));
        $temporaryUrl = Storage::disk(TaskSubmission::STORAGE_DISK)->temporaryUrl(
            $submission->storage_path,
            now()->addMinutes(TaskSubmission::DOWNLOAD_URL_TTL_MINUTES),
            [
                'ResponseContentDisposition' => 'attachment; filename="'.$safeDownloadName.'"',
            ],
        );

        return redirect()->away($temporaryUrl);
    }
}
