<?php

namespace App\Http\Requests\Access;

use App\Models\AccessRequest;
use App\Models\GroupRole;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreAccessRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');
        if ($task instanceof Task) {
            return Gate::allows('requestTask', [AccessRequest::class, $task]);
        }

        $role = $this->route('role');
        if ($role instanceof GroupRole) {
            return Gate::allows('requestRole', [AccessRequest::class, $role]);
        }

        return false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
