<?php

namespace App\Actions\Access;

use App\Exceptions\Access\AccessRequestActionException;
use App\Models\AccessRequest;
use App\Models\Group;
use App\Models\GroupRole;
use App\Models\Task;
use App\Models\User;
use App\Policies\GroupRolePolicy;
use App\Policies\TaskPolicy;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class CreateAccessRequestAction
{
    public function __construct(
        private readonly TaskPolicy $taskPolicy,
        private readonly GroupRolePolicy $rolePolicy,
        private readonly NotificationDispatcher $notifications,
    ) {}

    public function forTask(Group $group, Task $task, User $requester, ?string $reason = null): AccessRequest
    {
        return DB::transaction(function () use ($group, $task, $requester, $reason): AccessRequest {
            // Lock ordering: always lock Group first to serialize with leave/removal/archive flows.
            $lockedGroup = Group::whereKey($group->id)->lockForUpdate()->firstOrFail();

            if ($lockedGroup->isArchived() || ! $lockedGroup->hasMember($requester)) {
                throw new AccessRequestActionException('You must be an active member of this group to request access.');
            }

            $task->loadMissing(['project.group', 'assignment', 'role']);
            if ($task->project?->group_id !== $lockedGroup->id) {
                throw new AccessRequestActionException('Task does not belong to this group.');
            }

            if ($this->taskPolicy->hasIntrinsicViewAccess($requester, $task)) {
                throw new AccessRequestActionException('You already have access to this task.');
            }

            $existing = AccessRequest::query()
                ->where('group_id', $lockedGroup->id)
                ->where('requester_id', $requester->id)
                ->where('task_id', $task->id)
                ->whereIn('status', AccessRequest::ACTIVE_STATUSES)
                ->first();

            if ($existing !== null) {
                throw new AccessRequestActionException(
                    $existing->isApproved()
                        ? 'You already have approved read-only access to this task.'
                        : 'You already have a pending access request for this task.'
                );
            }

            try {
                $accessRequest = AccessRequest::create([
                    'group_id' => $lockedGroup->id,
                    'requester_id' => $requester->id,
                    'task_id' => $task->id,
                    'group_role_id' => null,
                    'status' => AccessRequest::STATUS_PENDING,
                    'reason' => $reason !== null ? trim($reason) : null,
                ]);
            } catch (UniqueConstraintViolationException|QueryException $exception) {
                if ($this->isUniqueConstraintViolation($exception)) {
                    throw new AccessRequestActionException('You already have a pending or approved access request for this task.');
                }

                throw $exception;
            }

            $this->notifications->dispatch(
                recipients: $this->notifications->groupAndRoleLeaderIds($lockedGroup, $task->role_id),
                eventType: 'access_requested',
                message: 'A group member requested read-only access to a task.',
                targetUrl: route('groups.access-requests.index', $lockedGroup),
                excludeActor: $requester,
            );

            return $accessRequest;
        });
    }

    public function forRole(Group $group, GroupRole $role, User $requester, ?string $reason = null): AccessRequest
    {
        return DB::transaction(function () use ($group, $role, $requester, $reason): AccessRequest {
            // Lock ordering: always lock Group first to serialize with leave/removal/archive flows.
            $lockedGroup = Group::whereKey($group->id)->lockForUpdate()->firstOrFail();

            if ($lockedGroup->isArchived() || ! $lockedGroup->hasMember($requester)) {
                throw new AccessRequestActionException('You must be an active member of this group to request access.');
            }

            if ((int) $role->group_id !== (int) $lockedGroup->id) {
                throw new AccessRequestActionException('Role does not belong to this group.');
            }

            if ($this->rolePolicy->hasIntrinsicViewAccess($requester, $role)) {
                throw new AccessRequestActionException('You already have access to this role task board.');
            }

            $existing = AccessRequest::query()
                ->where('group_id', $lockedGroup->id)
                ->where('requester_id', $requester->id)
                ->where('group_role_id', $role->id)
                ->whereIn('status', AccessRequest::ACTIVE_STATUSES)
                ->first();

            if ($existing !== null) {
                throw new AccessRequestActionException(
                    $existing->isApproved()
                        ? 'You already have approved read-only access to this role task board.'
                        : 'You already have a pending access request for this role task board.'
                );
            }

            try {
                $accessRequest = AccessRequest::create([
                    'group_id' => $lockedGroup->id,
                    'requester_id' => $requester->id,
                    'task_id' => null,
                    'group_role_id' => $role->id,
                    'status' => AccessRequest::STATUS_PENDING,
                    'reason' => $reason !== null ? trim($reason) : null,
                ]);
            } catch (UniqueConstraintViolationException|QueryException $exception) {
                if ($this->isUniqueConstraintViolation($exception)) {
                    throw new AccessRequestActionException('You already have a pending or approved access request for this role task board.');
                }

                throw $exception;
            }

            $this->notifications->dispatch(
                recipients: $this->notifications->groupAndRoleLeaderIds($lockedGroup, $role->id),
                eventType: 'access_requested',
                message: "A group member requested read-only access to the {$role->name} role board.",
                targetUrl: route('groups.access-requests.index', $lockedGroup),
                excludeActor: $requester,
            );

            return $accessRequest;
        });
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        if ($exception instanceof UniqueConstraintViolationException) {
            return true;
        }

        $sqlState = $exception->errorInfo[0] ?? null;

        return in_array($sqlState, ['23000', '23505'], true);
    }
}
