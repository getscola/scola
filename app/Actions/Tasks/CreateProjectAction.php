<?php

namespace App\Actions\Tasks;

use App\Models\Group;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateProjectAction
{
    /**
     * @param  array{title: string, description?: string|null, target_deadline?: string|null}  $data
     */
    public function execute(Group $group, User $actor, array $data): Project
    {
        return DB::transaction(function () use ($group, $actor, $data): Project {
            return $group->projects()->create([
                'created_by' => $actor->id,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'target_deadline' => $data['target_deadline'] ?? null,
                'status' => Project::STATUS_ACTIVE,
            ]);
        });
    }
}
