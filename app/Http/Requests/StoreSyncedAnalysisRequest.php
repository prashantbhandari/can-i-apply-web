<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSyncedAnalysisRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'job_title' => ['nullable', 'string', 'max:200'],
            'source_url' => ['nullable', 'url:http,https', 'max:2048'],
            'job_text' => ['required', 'string', 'max:100000'],
            'result' => ['required', 'array'],
            'raw' => ['nullable', 'string'],
            'provider' => ['required', 'string', 'max:32'],
            'model' => ['required', 'string', 'max:100'],
        ];
    }
}
