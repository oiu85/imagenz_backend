<?php

namespace App\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CreateImageJobRequest extends FormRequest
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

        if (!$this->has('idempotency_key') &&
            $this->headers->has('Idempotency-Key')) {
            $this->merge([
                'idempotency_key' => $this->header('Idempotency-Key'),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'prompt' => [
                'required',
                'string',
                'max:'.config('image_gen.limits.max_prompt_length'),
            ],
            'size' => ['required', 'string', 'max:32'],
            'quality' => ['nullable', 'in:hd'],
            'model' => ['nullable', 'string', 'max:64'],
            'user_id' => ['nullable', 'string', 'min:6', 'max:128'],
            'idempotency_key' => ['nullable', 'string', 'max:128'],
        ];
    }
}
