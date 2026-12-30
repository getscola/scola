<?php

namespace App\Http\Requests\Decisions;

use App\Models\Election;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class CastElectionVoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $election = $this->route('election');

        return $election instanceof Election
            && Gate::allows('vote', $election);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'candidate_id' => ['required', 'integer', 'exists:election_candidates,id'],
        ];
    }
}
