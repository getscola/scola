<?php

namespace App\Actions\Tasks;

use App\Exceptions\Tasks\TaskActionException;
use App\Models\Group;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Policies\TaskPolicy;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class UploadTaskSubmissionAction
{
    public function __construct(
        private readonly TaskPolicy $policy,
        private readonly NotificationDispatcher $notifications,
    ) {}

    /**
     * Upload a batch of files to private storage and persist them under one incremented version number.
     *
     * Files are written to object storage before acquiring the database row lock so slow
     * storage I/O never holds a transaction lock. Any uploaded objects are cleaned up if
     * persisting the batch fails.
     *
     * @param  list<UploadedFile>  $files
     * @return Collection<int, TaskSubmission>
     */
    public function execute(Task $task, User $actor, array $files): Collection
    {
        $task->loadMissing(['project.group', 'assignment']);

        if (! $this->policy->uploadSubmission($actor, $task)) {
            throw new TaskActionException('Only the task assignee can upload submission files.');
        }

        if ($files === [] || count($files) > TaskSubmission::MAX_FILES_PER_UPLOAD) {
            throw new TaskActionException(sprintf(
                'You must upload between 1 and %d files per submission.',
                TaskSubmission::MAX_FILES_PER_UPLOAD,
            ));
        }

        $disk = Storage::disk(TaskSubmission::STORAGE_DISK);
        $uploadedMeta = [];
        $storedPaths = [];

        try {
            foreach ($files as $file) {
                $uploadedMeta[] = $this->storeFile($disk, $task, $file, $storedPaths);
            }

            return DB::transaction(function () use ($task, $actor, $uploadedMeta): Collection {
                $lockedTask = Task::query()
                    ->lockForUpdate()
                    ->findOrFail($task->id);

                $currentMaxVersion = (int) TaskSubmission::query()
                    ->where('task_id', $lockedTask->id)
                    ->max('version');

                $nextVersion = $currentMaxVersion + 1;
                $created = new Collection;

                foreach ($uploadedMeta as $meta) {
                    $created->push(TaskSubmission::create([
                        'task_id' => $lockedTask->id,
                        'user_id' => $actor->id,
                        'version' => $nextVersion,
                        'original_name' => $meta['original_name'],
                        'mime_type' => $meta['mime_type'],
                        'size_bytes' => $meta['size_bytes'],
                        'storage_path' => $meta['storage_path'],
                    ]));
                }

                $group = $task->project->group;
                $recipientIds = $this->notifications->groupAndRoleLeaderIds($group, $lockedTask->role_id);

                if ($lockedTask->reviewer_user_id !== null) {
                    $recipientIds[] = (int) $lockedTask->reviewer_user_id;
                }

                $this->notifications->dispatch(
                    recipients: $recipientIds,
                    eventType: 'submission_uploaded',
                    message: "A new submission (v{$nextVersion}) was uploaded for task \"{$lockedTask->title}\".",
                    targetUrl: route('groups.tasks.show', [$group, $lockedTask]),
                    excludeActor: $actor,
                );

                return $created;
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                $disk->delete($storedPaths);
            }

            throw $exception;
        }
    }

    /**
     * Store a single uploaded file under a unique system-generated private object key.
     *
     * @param  Filesystem  $disk
     * @param  list<string>  $storedPaths
     * @return array{original_name: string, mime_type: string, size_bytes: int, storage_path: string}
     */
    private function storeFile($disk, Task $task, UploadedFile $file, array &$storedPaths): array
    {
        $extension = $this->safeExtension($file);
        $objectId = (string) Str::orderedUuid();
        /** @var Project $project */
        $project = $task->project;
        /** @var Group $group */
        $group = $project->group;
        $directory = sprintf(
            'submissions/%s/%s',
            $group->public_id,
            $task->public_id,
        );
        $filename = $extension !== '' ? "{$objectId}.{$extension}" : $objectId;

        $storedPath = $disk->putFileAs($directory, $file, $filename);

        if ($storedPath === false) {
            throw new TaskActionException('Failed to store one or more uploaded files.');
        }

        $storedPaths[] = $storedPath;

        return [
            'original_name' => $this->sanitizeOriginalName($file->getClientOriginalName()),
            'mime_type' => $file->getMimeType() ?: ($file->getClientMimeType() ?: 'application/octet-stream'),
            'size_bytes' => (int) ($file->getSize() ?: 0),
            'storage_path' => $storedPath,
        ];
    }

    private function safeExtension(UploadedFile $file): string
    {
        $raw = strtolower((string) ($file->getClientOriginalExtension() ?: $file->guessExtension()));

        return preg_replace('/[^a-z0-9]/', '', $raw) ?? '';
    }

    private function sanitizeOriginalName(string $name): string
    {
        $base = basename(str_replace('\\', '/', $name));
        $cleaned = preg_replace('/[\x00-\x1F\x7F]/', '', $base) ?? '';
        $trimmed = trim($cleaned);

        return $trimmed !== '' ? Str::limit($trimmed, 255, '') : 'file';
    }
}
