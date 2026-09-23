<?php

namespace Tests\Unit\Services\JobAnalysis;

use App\Services\JobAnalysis\ProfileSchema;
use PHPUnit\Framework\TestCase;

class ProfileSchemaTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function completeProfile(): array
    {
        $profile = ProfileSchema::defaults();
        $profile['experience']['primaryStack'] = ['PHP'];
        $profile['location']['country'] = 'Nepal';
        $profile['location']['timezone'] = 'Asia/Kathmandu';
        $profile['location']['workAuth']['remoteAnywhere'] = true;

        return $profile;
    }

    public function test_merge_fills_fields_missing_from_an_older_stored_profile(): void
    {
        $merged = ProfileSchema::merge(['location' => ['country' => 'Nepal']]);

        $this->assertSame('Nepal', $merged['location']['country']);
        $this->assertSame('senior', $merged['experience']['seniority']);
        $this->assertFalse($merged['location']['workAuth']['remoteAnywhere']);
    }

    public function test_merge_replaces_lists_instead_of_combining_them(): void
    {
        $merged = ProfileSchema::merge(['preferences' => ['employmentTypes' => ['freelance']]]);

        $this->assertSame(['freelance'], $merged['preferences']['employmentTypes']);
    }

    public function test_merge_of_nothing_is_the_defaults(): void
    {
        $this->assertSame(ProfileSchema::defaults(), ProfileSchema::merge(null));
    }

    public function test_merge_ignores_a_stored_value_of_the_wrong_shape(): void
    {
        $merged = ProfileSchema::merge(['location' => 'Nepal', 'experience' => ['primaryStack' => 'PHP']]);

        $this->assertSame('', $merged['location']['country']);
        $this->assertSame([], $merged['experience']['primaryStack']);
    }

    public function test_a_fresh_profile_is_missing_everything_that_decides_a_verdict(): void
    {
        $result = ProfileSchema::validate(null);

        $this->assertFalse($result['ok']);
        $this->assertSame([
            'Primary stack is required (add at least one).',
            'Country of residence is required.',
            'Timezone is required.',
            'Select at least one way you could legally do the job.',
        ], $result['errors']);
        $this->assertCount(2, $result['warnings']);
    }

    public function test_a_complete_profile_validates(): void
    {
        $this->assertSame(
            ['ok' => true, 'errors' => [], 'warnings' => []],
            ProfileSchema::validate($this->completeProfile()),
        );
    }

    public function test_any_single_work_authorization_route_is_enough(): void
    {
        foreach (['remoteAnywhere', 'remoteRegion', 'sponsorRelocate', 'existingAuth', 'relocateNoSponsor'] as $route) {
            $this->assertTrue(ProfileSchema::hasWorkAuthRoute([$route => true]), $route);
        }

        $this->assertFalse(ProfileSchema::hasWorkAuthRoute(ProfileSchema::defaults()['location']['workAuth']));
    }

    public function test_validation_requires_an_employment_type_and_an_arrangement(): void
    {
        $profile = $this->completeProfile();
        $profile['preferences']['employmentTypes'] = [];
        $profile['preferences']['workArrangement'] = [];

        $this->assertSame([
            'Select at least one employment type.',
            'Select at least one work arrangement.',
        ], ProfileSchema::validate($profile)['errors']);
    }

    public function test_validation_rejects_missing_or_negative_years_of_experience(): void
    {
        foreach ([null, -1, 'lots'] as $years) {
            $profile = $this->completeProfile();
            $profile['experience']['yearsExperience'] = $years;

            $this->assertSame(['Years of experience is required.'], ProfileSchema::validate($profile)['errors']);
        }
    }

    public function test_form_input_is_normalised_into_the_profile_shape(): void
    {
        $profile = ProfileSchema::fromForm([
            'experience' => [
                'yearsExperience' => '7.5',
                'primaryStack' => ' PHP, Laravel ,, PHP ',
                'targetRoles' => 'Backend Engineer',
            ],
            'location' => ['workAuth' => ['remoteAnywhere' => '1', 'remoteRegionList' => 'APAC, EU']],
            'languages' => [
                ['language' => ' English ', 'proficiency' => 'fluent'],
                ['language' => '', 'proficiency' => 'basic'],
            ],
            'preferences' => [
                'workArrangement' => ['fully remote', 'hybrid'],
                'minComp' => ['amount' => '4000', 'currency' => 'USD', 'period' => 'month'],
                'minCompHard' => 'on',
            ],
            'customDealbreakers' => [
                ['text' => 'No crypto', 'hard' => '1'],
                ['text' => '', 'hard' => '1'],
            ],
        ]);

        $this->assertSame(7.5, $profile['experience']['yearsExperience']);
        $this->assertSame(['PHP', 'Laravel'], $profile['experience']['primaryStack']);
        $this->assertSame(['Backend Engineer'], $profile['experience']['targetRoles']);
        $this->assertTrue($profile['location']['workAuth']['remoteAnywhere']);
        $this->assertFalse($profile['location']['workAuth']['sponsorRelocate']);
        $this->assertSame(['APAC', 'EU'], $profile['location']['workAuth']['remoteRegionList']);
        $this->assertSame([['language' => 'English', 'proficiency' => 'fluent']], $profile['languages']);
        $this->assertSame(['fully remote', 'hybrid'], $profile['preferences']['workArrangement']);
        $this->assertSame(['amount' => '4000', 'currency' => 'USD', 'period' => 'month'], $profile['preferences']['minComp']);
        $this->assertTrue($profile['preferences']['minCompHard']);
        $this->assertFalse($profile['preferences']['employmentTypesHard']);
        $this->assertSame([['text' => 'No crypto', 'hard' => true]], $profile['customDealbreakers']);
    }

    public function test_form_input_accepts_lists_as_well_as_comma_separated_text(): void
    {
        $profile = ProfileSchema::fromForm(['experience' => ['primaryStack' => ['PHP', 'Laravel']]]);

        $this->assertSame(['PHP', 'Laravel'], $profile['experience']['primaryStack']);
    }

    public function test_form_input_with_a_non_numeric_year_count_leaves_it_unset(): void
    {
        $this->assertNull(ProfileSchema::fromForm(['experience' => ['yearsExperience' => 'many']])['experience']['yearsExperience']);
    }

    public function test_completeness_grows_as_the_profile_is_filled_in(): void
    {
        $this->assertSame(31, ProfileSchema::completeness(ProfileSchema::defaults()));
        $this->assertSame(56, ProfileSchema::completeness($this->completeProfile()));
    }

    public function test_overlay_applies_fields_the_resume_found(): void
    {
        $profile = ProfileSchema::overlay(ProfileSchema::defaults(), [
            'experience' => ['primaryStack' => ['PHP', 'Laravel'], 'yearsExperience' => 6],
            'location' => ['country' => 'Nepal'],
        ]);

        $this->assertSame(['PHP', 'Laravel'], $profile['experience']['primaryStack']);
        $this->assertSame(6, $profile['experience']['yearsExperience']);
        $this->assertSame('Nepal', $profile['location']['country']);
    }

    public function test_overlay_leaves_fields_the_resume_did_not_find(): void
    {
        $base = ProfileSchema::defaults();
        $base['location']['country'] = 'Existing Country';
        $base['experience']['secondaryTech'] = ['Kept'];

        $profile = ProfileSchema::overlay($base, [
            'location' => ['country' => null],
            'experience' => ['secondaryTech' => [], 'primaryStack' => ['PHP']],
        ]);

        $this->assertSame('Existing Country', $profile['location']['country']);
        $this->assertSame(['Kept'], $profile['experience']['secondaryTech']);
        $this->assertSame(['PHP'], $profile['experience']['primaryStack']);
    }

    public function test_overlay_does_not_wipe_untouched_top_level_sections(): void
    {
        $base = ProfileSchema::defaults();
        $base['preferences']['minComp']['amount'] = '4000';

        $profile = ProfileSchema::overlay($base, ['experience' => ['yearsExperience' => 3]]);

        $this->assertSame('4000', $profile['preferences']['minComp']['amount']);
        $this->assertSame(3, $profile['experience']['yearsExperience']);
    }
}
