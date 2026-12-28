<?php

namespace App\Http\Requests\Groups;

use App\Models\Group;
use App\Models\GroupRole;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGroupRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $group = $this->route('group');

        return $group instanceof Group && $user->can('manage', [GroupRole::class, $group]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
        ];
    }
}
