<?php

namespace App\Http\Requests\Decisions;

use App\Models\Group;
use App\Models\Poll;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StorePollRequest extends FormRequest
{
    public function authorize(): bool
    {
        $group = $this->route('group');

        return $group instanceof Group
            && Gate::allows('create', [Poll::class, $group]);
    }

    protected function prepareForValidation(): void
    {
        $options = $this->input('options');
        if (is_array($options)) {
            $this->merge([
                'options' => array_map(
                    fn (mixed $value): mixed => is_string($value) ? trim($value) : $value,
                    $options,
                ),
            ]);
        }

        $question = $this->input('question');
        if (is_string($question)) {
            $this->merge(['question' => trim($question)]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'max:255'],
            'rule' => ['required', 'string', Rule::in(Poll::RULES)],
            'closes_at' => ['required', 'date', 'after:now'],
            'options' => ['required', 'array', 'min:2', 'max:20'],
            'options.*' => ['required', 'string', 'max:255', 'distinct:ignore_case'],
        ];
    }
}
