<?php

namespace App\Http\Requests;

use App\Services\JobSearch\Sources\CareerPageSource;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCareerPagesRequest extends FormRequest
{
    /**
     * One URL per line in the form becomes a list.
     */
    protected function prepareForValidation(): void
    {
        $lines = preg_split('/\s+/', (string) $this->input('career_pages'), -1, PREG_SPLIT_NO_EMPTY);

        $this->merge(['career_pages' => array_values(array_unique($lines))]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'career_pages' => ['present', 'array', 'max:30'],
            'career_pages.*' => ['string', 'max:255', function (string $attribute, mixed $value, Closure $fail): void {
                if (CareerPageSource::fromUrl($value) === null) {
                    $fail("{$value} is not a Greenhouse, Lever or Ashby job board.");
                }
            }],
        ];
    }
}
