<?php

namespace App\Http\Requests;

use App\Services\JobAnalysis\Providers\ProviderCatalog;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLlmSettingsRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'provider' => ['required', Rule::in(array_keys(ProviderCatalog::PROVIDERS))],
            // Blank means "keep the stored key".
            'api_key' => ['nullable', 'string', 'max:500'],
            'model' => ['required', 'string', 'max:100'],
            'preset' => ['nullable', Rule::in(array_keys(ProviderCatalog::OPENAI_PRESETS))],
            'base_url' => [
                Rule::requiredIf(fn (): bool => $this->input('provider') === 'openai-compatible'),
                'nullable', 'url:http,https', 'max:255',
            ],
        ];
    }
}
