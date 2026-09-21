<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AnalyzeJobRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'job_title' => ['nullable', 'string', 'max:200'],
            'job_text' => ['required', 'string', 'min:200', 'max:30000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'job_text.required' => 'Paste the job description to analyse.',
            'job_text.min' => 'That looks too short to be a full job posting. Paste the whole description (at least :min characters).',
        ];
    }
}
