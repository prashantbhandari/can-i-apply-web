<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Profile;
use App\Models\User;
use App\Services\JobAnalysis\ProfileSchema;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfileControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    /**
     * A valid form submission, as the browser would send it.
     *
     * @param  array<string, mixed>  $overrides  dot-path => value
     * @return array<string, mixed>
     */
    private function formInput(array $overrides = []): array
    {
        $input = [
            'experience' => [
                'yearsExperience' => '7',
                'seniority' => 'lead',
                'education' => 'bachelors',
                'targetRoles' => ['Backend Engineer', 'Platform Engineer'],
                'primaryStack' => ['PHP', 'Laravel', 'MySQL'],
                'secondaryTech' => ['Docker'],
            ],
            'location' => [
                'country' => 'Nepal',
                'timezone' => 'Asia/Kathmandu',
                'citizenships' => ['Nepal'],
                'workAuth' => ['remoteAnywhere' => '1', 'remoteRegion' => '1', 'remoteRegionList' => ['APAC', 'EU']],
            ],
            'languages' => [['language' => 'English', 'proficiency' => 'fluent'], ['language' => '', 'proficiency' => 'basic']],
            'preferences' => [
                'employmentTypes' => ['full-time employee'],
                'workArrangement' => ['fully remote', 'hybrid'],
                'workArrangementHard' => '1',
                'remoteScope' => 'worldwide only',
                'minComp' => ['amount' => '4000', 'currency' => 'USD', 'period' => 'month'],
                'noticePeriod' => '2 weeks',
            ],
            'customDealbreakers' => [['text' => 'No crypto', 'hard' => '1'], ['text' => '', 'hard' => '']],
            'additionalNotes' => 'Prefers small teams.',
        ];

        foreach ($overrides as $path => $value) {
            data_set($input, $path, $value);
        }

        return $input;
    }

    public function test_edit_shows_the_saved_profile_and_how_complete_it_is(): void
    {
        Profile::factory()->create();

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('value="Nepal"', false)
            ->assertSee('data-tags="[&quot;PHP&quot;,&quot;Laravel&quot;]"', false)
            ->assertSee('Completeness')
            ->assertDontSee('Still needed before analysis works:');
    }

    public function test_edit_lists_what_is_still_missing_from_a_fresh_profile(): void
    {
        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Still needed before analysis works:')
            ->assertSee('Primary stack is required')
            ->assertSee('Country of residence is required.')
            ->assertSee('Select at least one way you could legally do the job.')
            ->assertSee('Worth filling in — these carry the most weight:')
            ->assertSee('Work authorization is blank');
    }

    public function test_edit_shows_the_same_sections_as_the_extension_in_the_same_order(): void
    {
        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSeeInOrder([
                'Experience &amp; stack',
                'Location &amp; work authorization',
                'Languages',
                'Job preferences',
                'Custom dealbreakers',
                'Additional notes',
            ], false);
    }

    public function test_edit_offers_country_and_timezone_suggestions(): void
    {
        $this->get(route('profile.edit'))
            ->assertSee('<datalist id="country-list">', false)
            ->assertSee('<option>Nepal</option>', false)
            ->assertSee('<datalist id="tz-list">', false)
            ->assertSee('<option>Asia/Kathmandu</option>', false);
    }

    public function test_only_the_first_two_sections_start_open(): void
    {
        $html = $this->get(route('profile.edit'))->getContent();

        $this->assertSame(2, substr_count($html, '<details open'));
        $this->assertSame(6, substr_count($html, '<details'));
    }

    public function test_a_section_with_a_validation_error_opens_itself(): void
    {
        $html = $this->from(route('profile.edit'))
            ->followingRedirects()
            ->put(route('profile.update'), $this->formInput(['preferences.remoteScope' => 'moon']))
            ->getContent();

        $this->assertSame(3, substr_count($html, '<details open'));
    }

    public function test_the_region_and_existing_authorization_fields_stay_hidden_until_ticked(): void
    {
        Profile::factory()->create();

        $this->get(route('profile.edit'))
            ->assertSee('id="wa-remoteRegion-sub" hidden', false)
            ->assertSee('id="wa-existingAuth-sub" hidden', false);
    }

    public function test_the_region_and_existing_authorization_fields_show_when_those_routes_are_saved(): void
    {
        $this->put(route('profile.update'), $this->formInput([
            'location.workAuth.existingAuth' => '1',
            'location.workAuth.existingAuthList' => ['UK'],
        ]));

        $this->get(route('profile.edit'))
            ->assertDontSee('id="wa-remoteRegion-sub" hidden', false)
            ->assertDontSee('id="wa-existingAuth-sub" hidden', false)
            ->assertSee('data-tags="[&quot;APAC&quot;,&quot;EU&quot;]"', false);
    }

    public function test_the_language_list_starts_with_english_when_none_are_saved(): void
    {
        Profile::factory()->create(['data' => [...ProfileSchema::defaults(), 'languages' => []]]);

        $this->get(route('profile.edit'))
            ->assertSee('name="languages[0][language]"', false)
            ->assertSee('value="English"', false);
    }

    public function test_new_rows_are_cloned_from_templates_with_an_index_placeholder(): void
    {
        $this->get(route('profile.edit'))
            ->assertSee('data-repeat-template="languages"', false)
            ->assertSee('name="languages[__INDEX__][language]"', false)
            ->assertSee('data-repeat-template="customDealbreakers"', false)
            ->assertSee('name="customDealbreakers[__INDEX__][text]"', false);
    }

    public function test_update_saves_the_submitted_profile_in_the_stored_shape(): void
    {
        $this->put(route('profile.update'), $this->formInput())
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'Saved.');

        $saved = Profile::sole()->mergedData();
        $this->assertSame(7, $saved['experience']['yearsExperience']);
        $this->assertSame('lead', $saved['experience']['seniority']);
        $this->assertSame(['Backend Engineer', 'Platform Engineer'], $saved['experience']['targetRoles']);
        $this->assertSame(['PHP', 'Laravel', 'MySQL'], $saved['experience']['primaryStack']);
        $this->assertSame('Asia/Kathmandu', $saved['location']['timezone']);
        $this->assertTrue($saved['location']['workAuth']['remoteAnywhere']);
        $this->assertFalse($saved['location']['workAuth']['sponsorRelocate']);
        $this->assertSame(['APAC', 'EU'], $saved['location']['workAuth']['remoteRegionList']);
        $this->assertSame([['language' => 'English', 'proficiency' => 'fluent']], $saved['languages']);
        $this->assertSame(['fully remote', 'hybrid'], $saved['preferences']['workArrangement']);
        $this->assertTrue($saved['preferences']['workArrangementHard']);
        $this->assertFalse($saved['preferences']['employmentTypesHard']);
        $this->assertSame(['amount' => '4000', 'currency' => 'USD', 'period' => 'month'], $saved['preferences']['minComp']);
        $this->assertSame([['text' => 'No crypto', 'hard' => true]], $saved['customDealbreakers']);
        $this->assertSame('Prefers small teams.', $saved['additionalNotes']);
        $this->assertTrue(ProfileSchema::validate($saved)['ok']);
    }

    public function test_update_replaces_the_existing_profile_rather_than_adding_another(): void
    {
        Profile::factory()->create();

        $this->put(route('profile.update'), $this->formInput(['location.country' => 'India']));

        $this->assertDatabaseCount('profiles', 1);
        $this->assertSame('India', Profile::sole()->mergedData()['location']['country']);
    }

    public function test_the_save_result_is_shown_after_saving(): void
    {
        $this->followingRedirects()
            ->put(route('profile.update'), $this->formInput())
            ->assertSee('Saved.');

        $this->followingRedirects()
            ->put(route('profile.update'), ['experience' => ['yearsExperience' => '3']])
            ->assertSee('Saved — but 4 required field(s) still missing.');
    }

    public function test_accepts_a_legacy_timezone_alias_such_as_the_one_browsers_report_for_nepal(): void
    {
        $this->put(route('profile.update'), $this->formInput(['location.timezone' => 'Asia/Katmandu']))
            ->assertSessionHasNoErrors();

        $this->assertSame('Asia/Katmandu', Profile::sole()->mergedData()['location']['timezone']);
    }

    public function test_unticking_a_box_saves_false(): void
    {
        Profile::factory()->create();

        $this->put(route('profile.update'), $this->formInput(['location.workAuth' => []]));

        $saved = Profile::sole()->mergedData();
        $this->assertFalse($saved['location']['workAuth']['remoteAnywhere']);
        $this->assertFalse(ProfileSchema::validate($saved)['ok']);
    }

    public function test_a_half_filled_profile_can_be_saved_but_is_not_ready_to_analyse(): void
    {
        $this->put(route('profile.update'), ['experience' => ['yearsExperience' => '3']])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('warning', 'Saved — but 4 required field(s) still missing.');

        $saved = Profile::sole()->mergedData();
        $this->assertSame(3, $saved['experience']['yearsExperience']);
        $this->assertFalse(ProfileSchema::validate($saved)['ok']);
    }

    /**
     * @return array<string, array{string, mixed, string}>
     */
    public static function invalidFields(): array
    {
        return [
            'unknown seniority' => ['experience.seniority', 'wizard', 'experience.seniority'],
            'unknown education' => ['experience.education', 'homeschooled', 'experience.education'],
            'negative experience' => ['experience.yearsExperience', '-2', 'experience.yearsExperience'],
            'absurd experience' => ['experience.yearsExperience', '150', 'experience.yearsExperience'],
            'unknown timezone' => ['location.timezone', 'Mars/Olympus', 'location.timezone'],
            'unknown existing auth region' => ['location.workAuth.existingAuthList', ['Atlantis'], 'location.workAuth.existingAuthList.0'],
            'unknown employment type' => ['preferences.employmentTypes', ['volunteer'], 'preferences.employmentTypes.0'],
            'unknown work arrangement' => ['preferences.workArrangement', ['on a boat'], 'preferences.workArrangement.0'],
            'unknown remote scope' => ['preferences.remoteScope', 'moon', 'preferences.remoteScope'],
            'unknown proficiency' => ['languages.0.proficiency', 'godlike', 'languages.0.proficiency'],
            'unknown company size' => ['preferences.companySize', ['galactic'], 'preferences.companySize.0'],
            'unknown notice period' => ['preferences.noticePeriod', 'someday', 'preferences.noticePeriod'],
            'negative compensation' => ['preferences.minComp.amount', '-5', 'preferences.minComp.amount'],
            'unknown currency' => ['preferences.minComp.currency', 'BTC', 'preferences.minComp.currency'],
            'unknown compensation period' => ['preferences.minComp.period', 'fortnight', 'preferences.minComp.period'],
            'overlong notes' => ['additionalNotes', str_repeat('a', 2001), 'additionalNotes'],
            'overlong dealbreaker' => ['customDealbreakers.0.text', str_repeat('a', 301), 'customDealbreakers.0.text'],
        ];
    }

    #[DataProvider('invalidFields')]
    public function test_update_rejects(string $path, mixed $value, string $errorKey): void
    {
        Profile::factory()->create();

        $this->put(route('profile.update'), $this->formInput([$path => $value]))
            ->assertSessionHasErrors($errorKey);

        $this->assertSame('Nepal', Profile::sole()->mergedData()['location']['country']);
        $this->assertSame(['PHP', 'Laravel'], Profile::sole()->mergedData()['experience']['primaryStack']);
    }

    public function test_after_a_validation_error_the_form_keeps_what_was_typed(): void
    {
        $this->from(route('profile.edit'))
            ->followingRedirects()
            ->put(route('profile.update'), $this->formInput(['location.timezone' => 'Mars/Olympus']))
            ->assertOk()
            ->assertSee('data-tags="[&quot;PHP&quot;,&quot;Laravel&quot;,&quot;MySQL&quot;]"', false)
            ->assertSee('data-tags="[&quot;Backend Engineer&quot;,&quot;Platform Engineer&quot;]"', false)
            ->assertSee('value="Nepal"', false)
            ->assertSee('value="Mars/Olympus"', false);
    }

    public function test_the_saved_profile_is_used_to_prefill_the_form_next_time(): void
    {
        $this->put(route('profile.update'), $this->formInput());

        $this->get(route('profile.edit'))
            ->assertSee('data-tags="[&quot;PHP&quot;,&quot;Laravel&quot;,&quot;MySQL&quot;]"', false)
            ->assertSee('data-tags="[&quot;APAC&quot;,&quot;EU&quot;]"', false)
            ->assertSee('value="No crypto"', false)
            ->assertSee('value="4000"', false)
            ->assertSee('Prefers small teams.');
    }
}
