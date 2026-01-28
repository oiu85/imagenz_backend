<?php

namespace App\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ListImageJobsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (!$this->has('user_id') && $this->headers->has('X-User-Id')) {
            $this->merge(['user_id' => $this->header('X-User-Id')]);
        }
    }

    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'string', 'min:6', 'max:128'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }
}
