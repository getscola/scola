<?php

namespace App\Models;

use Database\Factories\TaskSubmissionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class TaskSubmission extends Model
{
    /** @use HasFactory<TaskSubmissionFactory> */
    use HasFactory;

    public const STORAGE_DISK = 's3';

    public const MAX_FILES_PER_UPLOAD = 5;

    public const MAX_FILE_SIZE_BYTES = 10 * 1024 * 1024;

    public const MAX_FILE_SIZE_KB = 10240;

    public const DOWNLOAD_URL_TTL_MINUTES = 5;

    /**
     * Approved client extensions for task file uploads.
     *
     * @var list<string>
     */
    public const ALLOWED_EXTENSIONS = [
        'pdf',
        'doc',
        'docx',
        'ppt',
        'pptx',
        'xls',
        'xlsx',
        'txt',
        'md',
        'png',
        'jpg',
        'jpeg',
        'zip',
    ];

    /**
     * Approved guessed MIME extensions for server-side content verification.
     *
     * @var list<string>
     */
    public const ALLOWED_MIMES = [
        'pdf',
        'doc',
        'docx',
        'ppt',
        'pptx',
        'xls',
        'xlsx',
        'txt',
        'md',
        'png',
        'jpg',
        'jpeg',
        'zip',
    ];

    protected $fillable = [
        'public_id',
        'task_id',
        'user_id',
        'version',
        'original_name',
        'mime_type',
        'size_bytes',
        'storage_path',
    ];

    /**
     * Hide internal storage object keys from accidental serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'storage_path',
    ];

    protected static function booted(): void
    {
        static::creating(function (TaskSubmission $submission): void {
            if (empty($submission->public_id)) {
                $submission->public_id = (string) Str::orderedUuid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'size_bytes' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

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
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
