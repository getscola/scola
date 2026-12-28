<?php

namespace App\Actions\Tasks;

use App\Models\Project;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UpdateProjectAction
{
    /**
     * @param  array{title?: string, description?: string|null, target_deadline?: string|null, status?: string}  $data
     */
    public function execute(Project $project, array $data): Project
    {
        return DB::transaction(function () use ($project, $data): Project {
            $project->fill(Arr::only($data, ['title', 'description', 'target_deadline', 'status']));
            $project->save();

            return $project->refresh();
        });
    }
}
