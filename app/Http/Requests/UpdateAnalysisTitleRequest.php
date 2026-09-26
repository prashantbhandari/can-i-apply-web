<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAnalysisTitleRequest extends FormRequest
{
    /**
     * A blank title means "no title" (falls back to Analysis::displayTitle()'s
     * derived-from-job_text default), not a literal empty string.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['job_title' => trim((string) $this->input('job_title')) ?: null]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'job_title' => ['nullable', 'string', 'max:200'],
        ];
    }
}
