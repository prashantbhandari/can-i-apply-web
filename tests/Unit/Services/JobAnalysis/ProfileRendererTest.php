<?php

namespace Tests\Unit\Services\JobAnalysis;

use App\Services\JobAnalysis\ProfileRenderer;
use App\Services\JobAnalysis\ProfileSchema;
use PHPUnit\Framework\TestCase;

class ProfileRendererTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $overrides  dot-path => value
     */
    private function render(array $overrides = []): string
    {
        $profile = ProfileSchema::defaults();
        foreach ($overrides as $path => $value) {
            data_set($profile, $path, $value);
        }

        return (new ProfileRenderer)->render($profile);
    }

    public function test_opens_with_seniority_first_target_role_and_experience(): void
    {
        $text = $this->render([
            'experience.seniority' => 'lead',
            'experience.targetRoles' => ['Backend Engineer', 'Platform Engineer'],
            'experience.yearsExperience' => 8,
        ]);

        $this->assertStringStartsWith('Lead backend engineer, 8 years experience.', $text);
        $this->assertStringContainsString('Target role titles: Backend Engineer, Platform Engineer.', $text);
    }

    public function test_falls_back_to_developer_when_no_target_role_is_set(): void
    {
        $this->assertStringStartsWith('Senior developer, 5 years experience.', $this->render());
    }

    public function test_states_location_with_the_timezone_offset(): void
    {
        $text = $this->render(['location.country' => 'Nepal', 'location.timezone' => 'Asia/Kathmandu']);

        $this->assertStringContainsString('Based in Nepal, Asia/Kathmandu (GMT+5:45).', $text);
    }

    public function test_labels_a_zero_offset_zone_as_gmt(): void
    {
        $this->assertStringContainsString('UTC (GMT).', $this->render(['location.timezone' => 'UTC']));
    }

    public function test_omits_the_offset_for_an_unknown_timezone(): void
    {
        $this->assertStringContainsString('Mars/Olympus.', $this->render(['location.timezone' => 'Mars/Olympus']));
    }

    public function test_lists_each_work_authorization_route_and_restates_the_open_ones(): void
    {
        $text = $this->render([
            'location.workAuth.remoteRegion' => true,
            'location.workAuth.remoteRegionList' => ['APAC', 'EU'],
            'location.workAuth.existingAuth' => true,
            'location.workAuth.existingAuthList' => ['UK'],
        ]);

        $this->assertStringContainsString('- Fully remote, hired from anywhere: NO', $text);
        $this->assertStringContainsString('- Remote within a region: APAC, EU', $text);
        $this->assertStringContainsString('- Existing work authorization: UK', $text);
        $this->assertStringContainsString(
            '=> This job is legally workable for the candidate if it is ANY of: remote within APAC / EU; '
            .'a role where the candidate already has work authorization (UK). Do NOT emit',
            $text,
        );
    }

    public function test_tells_the_model_to_flag_work_authorization_when_no_route_is_selected(): void
    {
        $text = $this->render();

        $this->assertStringContainsString('flag work authorization as a blocker', $text);
        $this->assertStringNotContainsString('legally workable', $text);
    }

    public function test_marks_preferences_hard_or_soft(): void
    {
        $text = $this->render([
            'preferences.employmentTypesHard' => true,
            'preferences.minComp.amount' => '4000',
            'preferences.minCompHard' => false,
            'preferences.industriesToAvoid' => ['gambling'],
            'preferences.industriesToAvoidHard' => true,
        ]);

        $this->assertStringContainsString('Accepts employment types: full-time employee, contractor / B2B [HARD].', $text);
        $this->assertStringContainsString('Minimum compensation: USD 4000/month [soft].', $text);
        $this->assertStringContainsString('Industries to avoid: gambling [HARD].', $text);
    }

    public function test_notes_worldwide_only_scope_for_remote_arrangements(): void
    {
        $text = $this->render(['preferences.remoteScope' => 'worldwide only']);

        $this->assertStringContainsString('(for remote roles, worldwide scope only)', $text);
    }

    public function test_omits_worldwide_scope_when_only_onsite_is_accepted(): void
    {
        $text = $this->render(['preferences.remoteScope' => 'worldwide only', 'preferences.workArrangement' => ['onsite']]);

        $this->assertStringNotContainsString('worldwide scope only', $text);
    }

    public function test_omits_empty_fields_instead_of_saying_not_specified(): void
    {
        $text = $this->render();

        $this->assertStringNotContainsString('Citizenship', $text);
        $this->assertStringNotContainsString('Minimum compensation', $text);
        $this->assertStringNotContainsString('Industries to avoid', $text);
        $this->assertStringNotContainsString('Additional', $text);
        $this->assertStringNotContainsString('not specified', $text);
    }

    public function test_includes_custom_dealbreakers_and_notes(): void
    {
        $text = $this->render([
            'customDealbreakers' => [['text' => 'No crypto companies', 'hard' => true], ['text' => '', 'hard' => true]],
            'additionalNotes' => "  Prefers small teams.  \n",
        ]);

        $this->assertStringContainsString("Additional user-defined dealbreakers:\n- No crypto companies [HARD]", $text);
        $this->assertStringEndsWith("Additional notes from the candidate:\nPrefers small teams.", $text);
    }
}
