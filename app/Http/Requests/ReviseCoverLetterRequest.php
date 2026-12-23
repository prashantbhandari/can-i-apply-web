<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * `content` is the text currently in the on-page editor, so edits the user
 * has not saved yet are revised too; without it the saved letter is used.
 */
class ReviseCoverLetterRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'instructions' => ['required', 'string', 'max:2000'],
            'content' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'instructions.required' => 'Describe the changes you want first.',
        ];
    }
}
