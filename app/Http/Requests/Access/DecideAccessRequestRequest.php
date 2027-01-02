<?php

namespace App\Http\Requests\Access;

use App\Models\AccessRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class DecideAccessRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $accessRequest = $this->route('accessRequest');

        return $accessRequest instanceof AccessRequest
            && Gate::allows('decide', $accessRequest);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(AccessRequest::DECISIONS)],
        ];
    }
}
