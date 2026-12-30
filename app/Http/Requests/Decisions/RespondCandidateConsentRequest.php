<?php

namespace App\Http\Requests\Decisions;

use App\Models\Election;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class RespondCandidateConsentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $election = $this->route('election');

        return $election instanceof Election
            && Gate::allows('consent', $election);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'consented' => ['required', 'boolean'],
        ];
    }
}
