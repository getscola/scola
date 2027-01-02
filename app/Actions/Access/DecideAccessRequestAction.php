<?php

namespace App\Actions\Access;

use App\Exceptions\Access\AccessRequestActionException;
use App\Models\AccessRequest;
use App\Models\Group;
use App\Models\Task;
use App\Models\User;
use App\Policies\AccessRequestPolicy;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Support\Facades\DB;

class DecideAccessRequestAction
{
    public function __construct(
        private readonly AccessRequestPolicy $policy,
        private readonly NotificationDispatcher $notifications,
    ) {}

    public function execute(Group $group, AccessRequest $accessRequest, User $decider, string $decision): AccessRequest
    {
        if (! in_array($decision, AccessRequest::DECISIONS, true)) {
            throw new AccessRequestActionException('Invalid access request decision.');
        }

        return DB::transaction(function () use ($group, $accessRequest, $decider, $decision): AccessRequest {
            // Lock ordering: Group -> AccessRequest to stay consistent with leave/removal flows.
            $lockedGroup = Group::whereKey($group->id)->lockForUpdate()->firstOrFail();
            $lockedRequest = AccessRequest::whereKey($accessRequest->id)->lockForUpdate()->firstOrFail();

            if ($lockedGroup->isArchived() || (int) $lockedRequest->group_id !== (int) $lockedGroup->id) {
                throw new AccessRequestActionException('Access request is not active in this group.');
            }

            if (! $this->policy->decide($decider, $lockedRequest)) {
                throw new AccessRequestActionException('You are not authorized to decide this access request.');
            }

            if (! $lockedRequest->isPending()) {
                throw new AccessRequestActionException('Only pending access requests can be decided.');
            }

            $lockedRequest->update([
                'status' => $decision,
                'decided_by' => $decider->id,
                'decided_at' => now(),
            ]);

            $isTaskRequest = $lockedRequest->task_id !== null;
            $targetUrl = route('groups.show', $lockedGroup);

            if ($decision === AccessRequest::STATUS_APPROVED) {
                if ($isTaskRequest) {
                    $task = Task::query()->whereKey($lockedRequest->task_id)->first();
                    if ($task !== null) {
                        $targetUrl = route('groups.tasks.show', [$lockedGroup, $task]);
                    }
                } elseif ($lockedRequest->group_role_id !== null) {
                    $targetUrl = route('groups.roles.tasks', [$lockedGroup, $lockedRequest->group_role_id]);
                }
            }

            $message = $isTaskRequest
                ? "Your task access request was {$decision}."
                : "Your role board access request was {$decision}.";

            $this->notifications->dispatch(
                recipients: (int) $lockedRequest->requester_id,
                eventType: 'access_request_decided',
                message: $message,
                targetUrl: $targetUrl,
                excludeActor: $decider,
            );

            return $lockedRequest->refresh();
        });
    }
}
