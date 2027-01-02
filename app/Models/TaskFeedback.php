<?php

namespace App\Models;

use Database\Factories\TaskFeedbackFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskFeedback extends Model
{
    /** @use HasFactory<TaskFeedbackFactory> */
    use HasFactory;

    public const ACTION_NOTE = 'note';

    public const ACTION_APPROVE = 'approve';

    public const ACTION_REQUEST_CHANGES = 'request_changes';

    public const ACTION_REOPEN = 'reopen';

    /**
     * Allowed review action types persisted on task feedback records.
     *
     * @var list<string>
     */
    public const ACTION_TYPES = [
        self::ACTION_NOTE,
        self::ACTION_APPROVE,
        self::ACTION_REQUEST_CHANGES,
        self::ACTION_REOPEN,
    ];

    protected $table = 'task_feedback';

    protected $fillable = [
        'task_id',
        'user_id',
        'action_type',
        'body',
    ];

    /**
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
