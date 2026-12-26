<?php

namespace App\Events\Groups;

use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class GroupMemberRemoved
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Group $group,
        public readonly User $user,
        public readonly string $reason,
    ) {}
}
