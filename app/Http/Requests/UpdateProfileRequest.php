<?php

namespace App\Http\Requests;

use App\Services\JobAnalysis\ProfileSchema;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    /**
     * Turn comma-separated text and checkboxes into the profile's shape
     * before validating. Required-ness is deliberately not enforced here so
     * a half-filled profile can be saved; the analysis itself refuses to run
     * until ProfileSchema::validate() passes.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(ProfileSchema::fromForm($this->all()));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $enums = ProfileSchema::ENUMS;

        return [
            'experience.yearsExperience' => ['nullable', 'numeric', 'min:0', 'max:60'],
            'experience.seniority' => ['nullable', Rule::in($enums['seniority'])],
            'experience.education' => ['nullable', Rule::in($enums['education'])],
            'experience.targetRoles.*' => ['string', 'max:100'],
            'experience.primaryStack.*' => ['string', 'max:100'],
            'experience.secondaryTech.*' => ['string', 'max:100'],

            'location.country' => ['nullable', 'string', 'max:100'],
            'location.timezone' => ['nullable', 'timezone:all_with_bc'],
            'location.citizenships.*' => ['string', 'max:100'],
            'location.workAuth.remoteAnywhere' => ['boolean'],
            'location.workAuth.remoteRegion' => ['boolean'],
            'location.workAuth.remoteRegionList.*' => ['string', 'max:100'],
            'location.workAuth.onsiteLocal' => ['boolean'],
            'location.workAuth.onsiteLocalList.*' => ['string', 'max:100'],
            'location.workAuth.sponsorRelocate' => ['boolean'],
            'location.workAuth.existingAuth' => ['boolean'],
            'location.workAuth.existingAuthList.*' => [Rule::in($enums['existingAuth'])],
            'location.workAuth.relocateNoSponsor' => ['boolean'],

            'languages.*.language' => ['string', 'max:60'],
            'languages.*.proficiency' => ['nullable', Rule::in($enums['proficiency'])],

            'preferences.employmentTypes.*' => [Rule::in($enums['employmentTypes'])],
            'preferences.employmentTypesHard' => ['boolean'],
            'preferences.workArrangement.*' => [Rule::in($enums['workArrangement'])],
            'preferences.workArrangementHard' => ['boolean'],
            'preferences.remoteScope' => ['nullable', Rule::in($enums['remoteScope'])],
            'preferences.minComp.amount' => ['nullable', 'numeric', 'min:0'],
            'preferences.minComp.currency' => ['nullable', Rule::in($enums['currency'])],
            'preferences.minComp.period' => ['nullable', Rule::in($enums['compPeriod'])],
            'preferences.minCompHard' => ['boolean'],
            'preferences.companySize.*' => [Rule::in($enums['companySize'])],
            'preferences.industriesToAvoid.*' => ['string', 'max:100'],
            'preferences.industriesToAvoidHard' => ['boolean'],
            'preferences.noticePeriod' => ['nullable', Rule::in($enums['noticePeriod'])],

            'customDealbreakers.*.text' => ['string', 'max:300'],
            'customDealbreakers.*.hard' => ['boolean'],
            'additionalNotes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
