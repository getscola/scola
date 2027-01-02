<?php

namespace App\Models;

use Database\Factories\GroupRoleMemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroupRoleMember extends Model
{
    /** @use HasFactory<GroupRoleMemberFactory> */
    use HasFactory;

    protected $fillable = [
        'role_id',
        'user_id',
    ];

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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
