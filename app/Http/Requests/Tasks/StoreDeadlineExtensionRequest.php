<?php

namespace App\Http\Requests\Tasks;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreDeadlineExtensionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        if (! $task instanceof Task || ! $this->user()) {
            return false;
        }

        return Gate::forUser($this->user())->allows('requestDeadlineExtension', $task);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'proposed_due_at' => ['required', 'date', 'after:now'],
            'reason' => ['required', 'string', 'max:2000'],
        ];
    }
}
