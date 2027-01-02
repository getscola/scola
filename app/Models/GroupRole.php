<?php

namespace App\Models;

use Database\Factories\GroupRoleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

class GroupRole extends Model
{
    /** @use HasFactory<GroupRoleFactory> */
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
    public function leader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'leader_user_id');
    }

    /**
     * @return BelongsToMany<User, $this, Pivot>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'group_role_members', 'role_id', 'user_id')
            ->withTimestamps();
    }

    /**
     * @return HasMany<GroupRoleMember, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(GroupRoleMember::class, 'role_id');
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'role_id');
    }

    /**
     * @return HasMany<AccessRequest, $this>
     */
    public function accessRequests(): HasMany
    {
        return $this->hasMany(AccessRequest::class, 'group_role_id');
    }
}
