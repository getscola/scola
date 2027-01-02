<?php

namespace App\Queries\Tasks;

use App\Models\DeadlineExtensionRequest;
use App\Models\Group;
use App\Models\Task;
use App\Models\TaskClarificationRequest;
use App\Models\TaskFeedback;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Policies\TaskPolicy;

class TaskDetailQuery
{
    public function __construct(
        private readonly TaskPolicy $policy,
    ) {}

    /**
     * Return strictly allowlisted task detail fields for an authorized viewer.
     *
     * @return array<string, mixed>
     */
    public function forTask(Group $group, Task $task, User $viewer): array
    {
        $task->loadMissing([
            'project:id,group_id,public_id,title,status',
            'role:id,leader_user_id,name',
            'assignment',
            'assignee:users.id,users.name,users.email',
            'reviewer:id,name,email',
            'submissions' => fn ($query) => $query
                ->select(['id', 'public_id', 'task_id', 'user_id', 'version', 'original_name', 'mime_type', 'size_bytes', 'created_at'])
                ->with('uploader:id,name,email')
                ->orderByDesc('version')
                ->orderBy('id'),
            'feedback' => fn ($query) => $query
                ->select(['id', 'task_id', 'user_id', 'action_type', 'body', 'created_at'])
                ->with('author:id,name,email')
                ->orderBy('created_at')
                ->orderBy('id'),
            'deadlineExtensionRequests' => fn ($query) => $query
                ->select(['id', 'task_id', 'user_id', 'proposed_due_at', 'reason', 'status', 'decided_by', 'decided_at', 'created_at'])
                ->with(['requester:id,name,email', 'decider:id,name,email'])
                ->orderByDesc('id'),
            'clarificationRequests' => fn ($query) => $query
                ->select(['id', 'task_id', 'user_id', 'question', 'answer', 'answered_by', 'answered_at', 'created_at'])
                ->with(['requester:id,name,email', 'answeredBy:id,name,email'])
                ->orderBy('created_at')
                ->orderBy('id'),
        ]);

        return [
            'group' => [
                'public_id' => $group->public_id,
                'name' => $group->name,
                'leader_user_id' => $group->leader_user_id,
            ],
            'project' => [
                'public_id' => $task->project->public_id,
                'title' => $task->project->title,
                'status' => $task->project->status,
            ],
            'task' => [
                'public_id' => $task->public_id,
                'title' => $task->title,
                'description' => $task->description,
                'priority' => $task->priority,
                'status' => $task->status,
                'due_at' => $task->due_at?->toIso8601String(),
                'role' => $task->role ? [
                    'id' => $task->role->id,
                    'name' => $task->role->name,
                ] : null,
                'assignee' => $task->assignee ? [
                    'id' => $task->assignee->id,
                    'name' => $task->assignee->name,
                    'email' => $task->assignee->email,
                ] : null,
                'reviewer' => $task->reviewer ? [
                    'id' => $task->reviewer->id,
                    'name' => $task->reviewer->name,
                    'email' => $task->reviewer->email,
                ] : null,
                'created_at' => $task->created_at?->toIso8601String(),
                'updated_at' => $task->updated_at?->toIso8601String(),
            ],
            'allowed_status_transitions' => $this->policy->allowedStatusTransitions($viewer, $task),
            'can_review' => $this->policy->canReview($viewer, $task),
            'is_read_only_viewer' => $this->policy->isReadOnlyViewer($viewer, $task),
            'can_ask_clarification' => $this->policy->askClarification($viewer, $task),
            'can_answer_clarification' => $this->policy->answerClarification($viewer, $task),
            'submissions' => $task->submissions->map(fn (TaskSubmission $submission): array => [
                'public_id' => $submission->public_id,
                'version' => $submission->version,
                'original_name' => $submission->original_name,
                'mime_type' => $submission->mime_type,
                'size_bytes' => $submission->size_bytes,
                'uploader' => $submission->uploader ? [
                    'id' => $submission->uploader->id,
                    'name' => $submission->uploader->name,
                    'email' => $submission->uploader->email,
                ] : null,
                'created_at' => $submission->created_at?->toIso8601String(),
            ])->values()->all(),
            'feedback' => $task->feedback->map(fn (TaskFeedback $entry): array => [
                'id' => $entry->id,
                'action_type' => $entry->action_type,
                'body' => $entry->body,
                'author' => $entry->author ? [
                    'id' => $entry->author->id,
                    'name' => $entry->author->name,
                    'email' => $entry->author->email,
                ] : null,
                'created_at' => $entry->created_at?->toIso8601String(),
            ])->values()->all(),
            'extension_requests' => $task->deadlineExtensionRequests->map(fn (DeadlineExtensionRequest $extension): array => [
                'id' => $extension->id,
                'proposed_due_at' => $extension->proposed_due_at?->toIso8601String(),
                'reason' => $extension->reason,
                'status' => $extension->status,
                'requester' => $extension->requester ? [
                    'id' => $extension->requester->id,
                    'name' => $extension->requester->name,
                    'email' => $extension->requester->email,
                ] : null,
                'decider' => $extension->decider ? [
                    'id' => $extension->decider->id,
                    'name' => $extension->decider->name,
                    'email' => $extension->decider->email,
                ] : null,
                'decided_at' => $extension->decided_at?->toIso8601String(),
                'created_at' => $extension->created_at?->toIso8601String(),
            ])->values()->all(),
            'clarifications' => $task->clarificationRequests->map(function (TaskClarificationRequest $clarification): array {
                $requester = $clarification->requester;
                $answeredBy = $clarification->answeredBy;

                return [
                    'id' => $clarification->id,
                    'question' => $clarification->question,
                    'requester' => $requester instanceof User ? [
                        'id' => $requester->id,
                        'name' => $requester->name,
                        'email' => $requester->email,
                    ] : null,
                    'answer' => $clarification->answer,
                    'answered_by' => $answeredBy instanceof User ? [
                        'id' => $answeredBy->id,
                        'name' => $answeredBy->name,
                        'email' => $answeredBy->email,
                    ] : null,
                    'answered_at' => $clarification->answered_at?->toIso8601String(),
                    'created_at' => $clarification->created_at?->toIso8601String(),
                ];
            })->values()->all(),
        ];
    }
}
