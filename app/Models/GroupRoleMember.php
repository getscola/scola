<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroupRoleMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'role_id',
        'user_id',
    ];

    public function role(): BelongsTo
    {
        return $this->belongsTo(GroupRole::class, 'role_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
