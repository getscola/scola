<?php

namespace App\Models;

use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $public_id
 * @property int $project_id
 * @property int|null $role_id
 * @property int $created_by
 * @property int|null $reviewer_user_id
 * @property string $title
 * @property string|null $description
 * @property string $priority
 * @property string $status
 * @property Carbon|null $due_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    public const PRIORITY_LOW = 'low';

    public const PRIORITY_MEDIUM = 'medium';

    public const PRIORITY_HIGH = 'high';

    public const PRIORITY_URGENT = 'urgent';

    public const PRIORITIES = [
        self::PRIORITY_LOW,
        self::PRIORITY_MEDIUM,
        self::PRIORITY_HIGH,
        self::PRIORITY_URGENT,
    ];

    public const STATUS_TODO = 'todo';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_FOR_REVIEW = 'for_review';

    public const STATUS_COMPLETED = 'completed';

    public const STATUSES = [
        self::STATUS_TODO,
        self::STATUS_IN_PROGRESS,
        self::STATUS_FOR_REVIEW,
        self::STATUS_COMPLETED,
    ];

    protected $fillable = [
        'public_id',
        'project_id',
        'role_id',
        'created_by',
        'reviewer_user_id',
        'title',
        'description',
        'priority',
        'status',
        'due_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (Task $task): void {
            if (empty($task->public_id)) {
                $task->public_id = (string) Str::orderedUuid();
            }

            if (empty($task->priority)) {
                $task->priority = self::PRIORITY_MEDIUM;
            }

            if (empty($task->status)) {
                $task->status = self::STATUS_TODO;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<GroupRole, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(GroupRole::class, 'role_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_user_id');
    }

    /**
     * @return HasOne<TaskAssignment, $this>
     */
    public function assignment(): HasOne
    {
        return $this->hasOne(TaskAssignment::class);
    }

    /**
     * @return HasMany<TaskSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(TaskSubmission::class);
    }

    /**
     * @return HasMany<TaskFeedback, $this>
     */
    public function feedback(): HasMany
    {
        return $this->hasMany(TaskFeedback::class);
    }

    /**
     * @return HasMany<TaskClarificationRequest, $this>
     */
    public function clarificationRequests(): HasMany
    {
        return $this->hasMany(TaskClarificationRequest::class);
    }

    /**
     * @return HasOneThrough<User, TaskAssignment, $this>
     */
    public function assignee(): HasOneThrough
    {
        return $this->hasOneThrough(
            User::class,
            TaskAssignment::class,
            'task_id',
            'id',
            'id',
            'user_id',
        );
    }

    /**
     * @return HasMany<AccessRequest, $this>
     */
    public function accessRequests(): HasMany
    {
        return $this->hasMany(AccessRequest::class);
    }

    /**
     * @return HasMany<DeadlineExtensionRequest, $this>
     */
    public function deadlineExtensionRequests(): HasMany
    {
        return $this->hasMany(DeadlineExtensionRequest::class);
    }
}
