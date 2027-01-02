<?php

namespace App\Http\Requests\Tasks;

use App\Models\DeadlineExtensionRequest;
use App\Models\Group;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class DecideDeadlineExtensionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $group = $this->route('group');
        $extension = $this->route('extension');

        if (! $group instanceof Group || ! $extension instanceof DeadlineExtensionRequest || ! $this->user()) {
            return false;
        }

        $extension->loadMissing(['task.project.group', 'task.assignment', 'task.role']);
        $task = $extension->task;
        $project = $task instanceof Task ? $task->project : null;

        if (! $task instanceof Task || ! $project instanceof Project || (int) $project->group_id !== (int) $group->id) {
            abort(404);
        }

        return Gate::forUser($this->user())->allows('decideDeadlineExtension', $task);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(DeadlineExtensionRequest::DECISIONS)],
        ];
    }
}
