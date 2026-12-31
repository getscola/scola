<?php

namespace App\Models;

use Database\Factories\AccessRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $group_id
 * @property int $requester_id
 * @property int|null $task_id
 * @property int|null $group_role_id
 * @property string $status
 * @property string|null $reason
 * @property int|null $decided_by
 * @property Carbon|null $decided_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class AccessRequest extends Model
{
    /** @use HasFactory<AccessRequestFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_DENIED = 'denied';

    public const STATUS_REVOKED = 'revoked';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_DENIED,
        self::STATUS_REVOKED,
    ];

    public const ACTIVE_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
    ];

    public const DECISIONS = [
        self::STATUS_APPROVED,
        self::STATUS_DENIED,
    ];

    protected $fillable = [
        'group_id',
        'requester_id',
        'task_id',
        'group_role_id',
        'status',
        'reason',
        'decided_by',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Group, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * @return BelongsTo<GroupRole, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(GroupRole::class, 'group_role_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    /**
     * Check whether the user holds approved read-only access to the given task
     * directly or through an approved request for the task's custom group role.
     */
    public static function hasApprovedTaskAccess(User $user, Task $task): bool
    {
        $task->loadMissing('project');
        $groupId = $task->project?->group_id;

        if ($groupId === null) {
            return false;
        }

        return self::query()
            ->where('group_id', $groupId)
            ->where('requester_id', $user->id)
            ->where('status', self::STATUS_APPROVED)
            ->where(function (Builder $query) use ($task): void {
                $query->where('task_id', $task->id);

                if ($task->role_id !== null) {
                    $query->orWhere('group_role_id', $task->role_id);
                }
            })
            ->exists();
    }

    public static function hasApprovedRoleAccess(User $user, GroupRole $role): bool
    {
        return self::query()
            ->where('group_id', $role->group_id)
            ->where('requester_id', $user->id)
            ->where('group_role_id', $role->id)
            ->where('status', self::STATUS_APPROVED)
            ->exists();
    }

    /**
     * Revoke all pending and approved access requests held by a member in a group.
     */
    public static function revokeActiveForMember(int $groupId, int $userId, ?int $decidedBy = null): int
    {
        $attributes = [
            'status' => self::STATUS_REVOKED,
            'decided_at' => now(),
        ];

        if ($decidedBy !== null) {
            $attributes['decided_by'] = $decidedBy;
        }

        return self::query()
            ->where('group_id', $groupId)
            ->where('requester_id', $userId)
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->update($attributes);
    }
}
