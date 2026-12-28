<?php

namespace App\Http\Requests\Settings;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Normalize optional messenger URL input before validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('messenger_url') && is_string($this->input('messenger_url'))) {
            $trimmed = trim($this->input('messenger_url'));

            $this->merge([
                'messenger_url' => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],

            'messenger_url' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
                'url:https',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value)) {
                        return;
                    }

                    if (! $this->isAllowedMessengerUrl($value)) {
                        $fail('The messenger URL must be a valid HTTPS link from m.me, messenger.com/t/, or facebook.com/messages/t/.');
                    }
                },
            ],
        ];
    }

    private function isAllowedMessengerUrl(string $url): bool
    {
        $parts = parse_url($url);

        if ($parts === false) {
            return false;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';

        if ($scheme !== 'https' || $host === '') {
            return false;
        }

        return match ($host) {
            'm.me' => trim($path, '/') !== '',
            'messenger.com', 'www.messenger.com' => str_starts_with($path, '/t/') && trim(substr($path, 3), '/') !== '',
            'facebook.com', 'www.facebook.com' => str_starts_with($path, '/messages/t/') && trim(substr($path, 12), '/') !== '',
            default => false,
        };
    }
}
