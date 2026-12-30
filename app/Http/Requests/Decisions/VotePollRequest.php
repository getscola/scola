<?php

namespace App\Http\Requests\Decisions;

use App\Models\Poll;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class VotePollRequest extends FormRequest
{
    public function authorize(): bool
    {
        $poll = $this->route('poll');

        return $poll instanceof Poll
            && Gate::allows('vote', $poll);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $poll = $this->route('poll');
        $pollId = $poll instanceof Poll ? $poll->id : 0;

        return [
            'poll_option_id' => [
                'required',
                'integer',
                Rule::exists('poll_options', 'id')->where('poll_id', $pollId),
            ],
        ];
    }
}
