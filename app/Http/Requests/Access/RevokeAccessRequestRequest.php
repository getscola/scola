<?php

namespace App\Http\Requests\Access;

use App\Models\AccessRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class RevokeAccessRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $accessRequest = $this->route('accessRequest');

        return $accessRequest instanceof AccessRequest
            && Gate::allows('revoke', $accessRequest);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
