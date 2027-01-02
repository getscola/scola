<?php

namespace App\Queries\Access;

use App\Models\AccessRequest;
use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class AccessRequestListQuery
{
    /**
     * List access requests scoped strictly to the group leader or custom roles led by the viewer.
     *
     * @param  array{status?: string|null}  $filters
     * @return array<string, mixed>
     */
    public function forGroup(Group $group, User $viewer, array $filters = []): array
    {
        $query = AccessRequest::query()
            ->with([
                'requester:id,name,email',
                'decider:id,name,email',
                'task:id,public_id,title,role_id',
                'task.role:id,name',
                'role:id,name',
            ])
            ->where('group_id', $group->id)
            ->orderByDesc('created_at');

        if (! $group->isLeader($viewer)) {
            $query->where(function (Builder $scoped) use ($viewer): void {
                $scoped->whereHas('role', fn (Builder $q) => $q->where('leader_user_id', $viewer->id))
                    ->orWhereHas('task.role', fn (Builder $q) => $q->where('leader_user_id', $viewer->id));
            });
        }

        if (! empty($filters['status']) && in_array($filters['status'], AccessRequest::STATUSES, true)) {
            $query->where('status', $filters['status']);
        }

        $requests = $query
            ->get()
            ->map(fn (AccessRequest $accessRequest): array => [
                'id' => $accessRequest->id,
                'status' => $accessRequest->status,
                'reason' => $accessRequest->reason,
                'target_type' => $accessRequest->task_id !== null ? 'task' : 'role',
                'requester' => $accessRequest->requester ? [
                    'id' => $accessRequest->requester->id,
                    'name' => $accessRequest->requester->name,
                    'email' => $accessRequest->requester->email,
                ] : null,
                'task' => $accessRequest->task ? [
                    'public_id' => $accessRequest->task->public_id,
                    'title' => $accessRequest->task->title,
                    'role' => $accessRequest->task->role ? [
                        'id' => $accessRequest->task->role->id,
                        'name' => $accessRequest->task->role->name,
                    ] : null,
                ] : null,
                'role' => $accessRequest->role ? [
                    'id' => $accessRequest->role->id,
                    'name' => $accessRequest->role->name,
                ] : null,
                'decider' => $accessRequest->decider ? [
                    'id' => $accessRequest->decider->id,
                    'name' => $accessRequest->decider->name,
                    'email' => $accessRequest->decider->email,
                ] : null,
                'decided_at' => $accessRequest->decided_at?->toIso8601String(),
                'created_at' => $accessRequest->created_at?->toIso8601String(),
                'updated_at' => $accessRequest->updated_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return [
            'group' => [
                'public_id' => $group->public_id,
                'name' => $group->name,
                'leader_user_id' => $group->leader_user_id,
            ],
            'access_requests' => $requests,
        ];
    }
}
