<?php

namespace App\Http\Requests\Tasks;

use App\Models\Task;
use App\Models\TaskFeedback;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreTaskFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        if (! $task instanceof Task || ! $this->user()) {
            return false;
        }

        return Gate::forUser($this->user())->allows('canReview', $task);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action_type' => ['required', 'string', Rule::in(TaskFeedback::ACTION_TYPES)],
            'body' => ['required', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $message = $this->input('action_type') === TaskFeedback::ACTION_REOPEN
            ? 'A written reason is required to reopen a completed task.'
            : 'A written feedback note is required.';

        return [
            'body.required' => $message,
        ];
    }
}
