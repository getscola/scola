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

        if ($group instanceof Group) {
            abort_unless($user->can('view', $group), 404);

            return $user->can('manageInvites', $group);
        }

        return true;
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
