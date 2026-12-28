<?php

namespace App\Queries\Tasks;

use App\Models\Group;
use App\Models\Project;

class ProjectListQuery
{
    /**
     * @return array<string, mixed>
     */
    public function forGroup(Group $group): array
    {
        $projects = $group->projects()
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Project $project): array => [
                'public_id' => $project->public_id,
                'title' => $project->title,
                'description' => $project->description,
                'target_deadline' => $project->target_deadline?->toDateString(),
                'status' => $project->status,
                'created_at' => $project->created_at?->toIso8601String(),
                'updated_at' => $project->updated_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return [
            'group' => [
                'public_id' => $group->public_id,
                'name' => $group->name,
                'leader_user_id' => $group->leader_user_id,
            ],
            'projects' => $projects,
        ];
    }
}
