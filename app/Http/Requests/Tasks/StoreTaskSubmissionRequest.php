<?php

namespace App\Http\Requests\Tasks;

use App\Models\Task;
use App\Models\TaskSubmission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreTaskSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        if (! $task instanceof Task || ! $this->user()) {
            return false;
        }

        return Gate::forUser($this->user())->allows('uploadSubmission', $task);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'files' => [
                'required',
                'array',
                'min:1',
                'max:'.TaskSubmission::MAX_FILES_PER_UPLOAD,
            ],
            'files.*' => [
                'required',
                'file',
                'max:'.TaskSubmission::MAX_FILE_SIZE_KB,
                'extensions:'.implode(',', TaskSubmission::ALLOWED_EXTENSIONS),
                'mimes:'.implode(',', TaskSubmission::ALLOWED_MIMES),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'files.required' => 'Please select at least one file to upload.',
            'files.max' => sprintf('You may upload at most %d files per submission.', TaskSubmission::MAX_FILES_PER_UPLOAD),
            'files.*.max' => 'Each file must not exceed 10 MB.',
            'files.*.extensions' => 'Only PDF, Word, PowerPoint, Excel, TXT, Markdown, PNG, JPG, and ZIP files are allowed.',
            'files.*.mimes' => 'Only PDF, Word, PowerPoint, Excel, TXT, Markdown, PNG, JPG, and ZIP files are allowed.',
        ];
    }
}
