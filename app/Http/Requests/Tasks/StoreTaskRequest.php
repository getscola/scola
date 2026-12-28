<?php

namespace App\Http\Requests\Tasks;

use App\Models\Group;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $group = $this->route('group');

        return $group instanceof Group && ($this->user()?->can('create', [Task::class, $group]) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'project_id' => ['required', 'string'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'assignee_user_id' => ['required', 'integer'],
            'reviewer_user_id' => ['nullable', 'integer', 'different:assignee_user_id'],
            'priority' => ['required', 'string', Rule::in(Task::PRIORITIES)],
            'due_at' => ['nullable', 'date'],
        ];
    }
}
