<?php

namespace App\Http\Requests\Tasks;

use App\Models\Group;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskClarificationRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class AnswerTaskClarificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $group = $this->route('group');
        $clarification = $this->route('clarification');

        if (! $group instanceof Group || ! $clarification instanceof TaskClarificationRequest || ! $this->user()) {
            return false;
        }

        $clarification->loadMissing(['task.project.group', 'task.assignment', 'task.role']);
        $task = $clarification->task;
        $project = $task instanceof Task ? $task->project : null;

        if (! $task instanceof Task || ! $project instanceof Project || (int) $project->group_id !== (int) $group->id) {
            abort(404);
        }

        return Gate::forUser($this->user())->allows('answerClarification', $task);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'answer' => ['required', 'string', 'max:5000'],
        ];
    }
}
