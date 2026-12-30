<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Election extends Model
{
    use HasFactory;

    public const STATUS_NOMINATING = 'nominating';

    public const STATUS_OPEN = 'open';

    public const STATUS_CLOSED = 'closed';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_DECLINED = 'declined';

    public const STATUSES = [
        self::STATUS_NOMINATING,
        self::STATUS_OPEN,
        self::STATUS_CLOSED,
        self::STATUS_ACCEPTED,
        self::STATUS_DECLINED,
    ];

    public const RESULT_VISIBLE_STATUSES = [
        self::STATUS_CLOSED,
        self::STATUS_ACCEPTED,
        self::STATUS_DECLINED,
    ];

    public const RESPONSE_ACCEPT = 'accept';

    public const RESPONSE_DECLINE = 'decline';

    public const RESPONSES = [
        self::RESPONSE_ACCEPT,
        self::RESPONSE_DECLINE,
    ];

    protected $fillable = [
        'group_id',
        'created_by',
        'winner_user_id',
        'status',
        'closes_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'closes_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'winner_user_id');
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(ElectionCandidate::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(ElectionVote::class);
    }

    public function isNominating(): bool
    {
        return $this->status === self::STATUS_NOMINATING;
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    public function isAccepted(): bool
    {
        return $this->status === self::STATUS_ACCEPTED;
    }

    public function isDeclined(): bool
    {
        return $this->status === self::STATUS_DECLINED;
    }

    public function areResultsVisible(): bool
    {
        return in_array($this->status, self::RESULT_VISIBLE_STATUSES, true);
    }

    public function isExpired(): bool
    {
        return $this->closes_at !== null && $this->closes_at->lessThanOrEqualTo(now());
    }

    public function isCreator(User $user): bool
    {
        return (int) $this->created_by === (int) $user->id;
    }

    public function isWinner(User $user): bool
    {
        return $this->winner_user_id !== null && (int) $this->winner_user_id === (int) $user->id;
    }
}
