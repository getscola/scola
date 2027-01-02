<?php

namespace App\Http\Requests\Decisions;

use App\Models\Election;
use App\Models\Group;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreElectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $group = $this->route('group');

        return $group instanceof Group
            && Gate::allows('create', [Election::class, $group]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'closes_at' => ['required', 'date', 'after:now'],
        ];
    }
}
