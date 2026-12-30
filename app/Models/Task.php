<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Support\Str;

class Task extends Model
{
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

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(GroupRole::class, 'role_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_user_id');
    }

    public function assignment(): HasOne
    {
        return $this->hasOne(TaskAssignment::class);
    }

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
