<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GroupRole extends Model
{
    use HasFactory;

    protected $fillable = [
        'group_id',
        'name',
        'leader_user_id',
    ];

    public function isLeader(User $user): bool
    {
        return $this->leader_user_id !== null
            && (int) $this->leader_user_id === (int) $user->id;
    }

    public function hasMember(User $user): bool
    {
        return $this->memberships()
            ->where('user_id', $user->id)
            ->exists();
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function leader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'leader_user_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'group_role_members', 'role_id', 'user_id')
            ->withTimestamps();
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(GroupRoleMember::class, 'role_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'role_id');
    }

    public function accessRequests(): HasMany
    {
        return $this->hasMany(AccessRequest::class, 'group_role_id');
    }
}
