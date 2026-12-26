<?php

namespace App\Http\Requests\Groups;

use App\Models\Group;
use Illuminate\Foundation\Http\FormRequest;

class StoreGroupInviteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $group = $this->route('group');

        return $group instanceof Group && $user->can('manageInvites', $group);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'expiration_hours' => ['nullable', 'integer', 'min:1', 'max:720'],
        ];
    }
}
