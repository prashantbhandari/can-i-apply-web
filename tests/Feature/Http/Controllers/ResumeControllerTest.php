<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\LlmSetting;
use App\Models\Profile;
use App\Models\Resume;
use App\Models\User;
use App\Services\JobAnalysis\ProfileSchema;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Testing\File as TestingFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResumeControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const ANTHROPIC_URL = 'https://api.anthropic.com/v1/messages';

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    /**
     * @return array<string, mixed>
     */
    private function parsedFields(array $overrides = []): array
    {
        return [
            'experience' => [
                'yearsExperience' => 6,
                'seniority' => 'senior',
                'targetRoles' => ['Backend Engineer'],
                'primaryStack' => ['PHP', 'Laravel'],
                'secondaryTech' => ['Docker'],
                'education' => 'bachelors',
            ],
            'location' => ['country' => 'Nepal'],
            'languages' => [['language' => 'English', 'proficiency' => 'fluent']],
            ...$overrides,
        ];
    }

    private function fakeAnthropic(array|string $reply, int $status = 200): void
    {
        $text = is_array($reply) ? json_encode($reply) : $reply;

        Http::preventStrayRequests();
        Http::fake([self::ANTHROPIC_URL => Http::response(['content' => [['type' => 'text', 'text' => $text]]], $status)]);
    }

    private function resumeFile(string $name = 'resume.txt', string $content = 'Senior PHP Developer. 6 years experience. Based in Nepal. Languages: English (fluent).'): TestingFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    public function test_uploads_a_resume_and_parses_it_with_the_configured_llm(): void
    {
        Storage::fake('local');
        Profile::factory()->create();
        LlmSetting::factory()->create();
        $this->fakeAnthropic($this->parsedFields());

        $response = $this->post(route('profile.resume.store'), ['resume' => $this->resumeFile()]);

        $response->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', function (string $message): bool {
                return str_contains($message, 'Resume uploaded and parsed');
            });

        $resume = Resume::sole();
        $this->assertSame('resume.txt', $resume->original_filename);
        $this->assertNull($resume->parse_error);
        $this->assertSame(6, $resume->parsed_data['experience']['yearsExperience']);
        $this->assertSame(['PHP', 'Laravel'], $resume->parsed_data['experience']['primaryStack']);
        Storage::disk('local')->assertExists($resume->path);
    }

    public function test_sends_the_extracted_text_to_the_llm(): void
    {
        Storage::fake('local');
        Profile::factory()->create();
        LlmSetting::factory()->create();
        $this->fakeAnthropic($this->parsedFields());

        $this->post(route('profile.resume.store'), [
            'resume' => $this->resumeFile('resume.txt', 'UNIQUE-RESUME-MARKER lots of experience here'),
        ]);

        Http::assertSent(fn ($request): bool => str_contains($request['messages'][0]['content'], 'UNIQUE-RESUME-MARKER'));
    }

    public function test_rejects_an_unsupported_file_type(): void
    {
        Storage::fake('local');
        Http::preventStrayRequests();

        $this->post(route('profile.resume.store'), [
            'resume' => UploadedFile::fake()->create('resume.exe', 10),
        ])->assertSessionHasErrors('resume');

        $this->assertDatabaseCount('resumes', 0);
    }

    public function test_uploading_a_new_resume_replaces_the_previous_one_and_its_file(): void
    {
        Storage::fake('local');
        Profile::factory()->create();
        LlmSetting::factory()->create();
        $this->fakeAnthropic($this->parsedFields());

        $this->post(route('profile.resume.store'), ['resume' => $this->resumeFile('first.txt')]);
        $first = Resume::sole();

        $this->post(route('profile.resume.store'), ['resume' => $this->resumeFile('second.txt')]);

        $this->assertDatabaseCount('resumes', 1);
        $this->assertSame('second.txt', Resume::sole()->original_filename);
        Storage::disk('local')->assertMissing($first->path);
    }

    public function test_upload_without_an_api_key_still_saves_the_file_with_a_warning(): void
    {
        Storage::fake('local');
        Profile::factory()->create();
        LlmSetting::factory()->withoutKey()->create();
        Http::preventStrayRequests();

        $this->post(route('profile.resume.store'), ['resume' => $this->resumeFile()])
            ->assertSessionHas('warning', function (string $message): bool {
                return str_contains($message, "couldn't be auto-extracted");
            });

        $resume = Resume::sole();
        $this->assertNotNull($resume->extracted_text);
        $this->assertNull($resume->parsed_data);
        $this->assertNotNull($resume->parse_error);
    }

    public function test_a_reply_that_is_not_json_is_saved_with_a_parse_error_instead_of_failing(): void
    {
        Storage::fake('local');
        Profile::factory()->create();
        LlmSetting::factory()->create();
        $this->fakeAnthropic('Sorry, I cannot help with that.');

        $this->post(route('profile.resume.store'), ['resume' => $this->resumeFile()])
            ->assertSessionHas('warning');

        $resume = Resume::sole();
        $this->assertNull($resume->parsed_data);
        $this->assertSame('The model did not return valid JSON.', $resume->parse_error);
    }

    public function test_a_long_provider_error_is_saved_without_overflowing_the_column(): void
    {
        Storage::fake('local');
        Profile::factory()->create();
        LlmSetting::factory()->create();
        Http::preventStrayRequests();
        Http::fake([self::ANTHROPIC_URL => Http::response(str_repeat('x', 2000), 500)]);

        $this->post(route('profile.resume.store'), ['resume' => $this->resumeFile()])
            ->assertSessionHas('warning');

        $resume = Resume::sole();
        $this->assertNull($resume->parsed_data);
        $this->assertLessThanOrEqual(255, strlen($resume->parse_error));
        $this->assertStringStartsWith('Could not extract fields: HTTP 500', $resume->parse_error);
    }

    public function test_destroy_removes_the_resume_and_its_file(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('resumes/x.pdf', 'stub');
        $resume = Resume::factory()->create(['path' => 'resumes/x.pdf']);

        $this->delete(route('profile.resume.destroy'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'Resume removed.');

        $this->assertModelMissing($resume);
        Storage::disk('local')->assertMissing('resumes/x.pdf');
    }

    public function test_autofill_does_not_touch_the_saved_profile(): void
    {
        Profile::factory()->create();
        Resume::factory()->create(['parsed_data' => $this->parsedFields()]);

        $this->post(route('profile.autofill'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', function (string $message): bool {
                return str_contains($message, 'Autofilled from your resume');
            });

        $this->assertSame(['PHP', 'Laravel'], Profile::sole()->mergedData()['experience']['primaryStack']);
    }

    public function test_autofill_prefills_the_form_with_resume_fields_and_keeps_the_rest_of_the_profile(): void
    {
        $data = ProfileSchema::defaults();
        $data['experience']['primaryStack'] = ['Ruby'];
        $data['experience']['secondaryTech'] = ['Kept As Is'];
        $data['location']['country'] = 'Kept Country';
        Profile::factory()->create(['data' => $data]);
        Resume::factory()->create(['parsed_data' => $this->parsedFields([
            'experience' => [
                'yearsExperience' => 6,
                'seniority' => 'senior',
                'targetRoles' => ['Backend Engineer'],
                'primaryStack' => ['PHP', 'Laravel'],
                'secondaryTech' => [],
                'education' => 'bachelors',
            ],
            'location' => ['country' => null],
        ])]);

        $this->followingRedirects()
            ->post(route('profile.autofill'))
            ->assertOk()
            ->assertSee('data-tags="[&quot;PHP&quot;,&quot;Laravel&quot;]"', false)
            ->assertSee('data-tags="[&quot;Kept As Is&quot;]"', false)
            ->assertSee('value="Kept Country"', false);
    }

    public function test_autofill_without_a_parsed_resume_warns_and_changes_nothing(): void
    {
        Profile::factory()->create();

        $this->post(route('profile.autofill'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('warning', 'No parsed resume to autofill from yet.');
    }

    public function test_edit_page_shows_the_uploaded_resume_and_autofill_button(): void
    {
        Resume::factory()->create(['original_filename' => 'my-cv.pdf']);

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('my-cv.pdf')
            ->assertSee('Autofill from resume');
    }

    public function test_edit_page_hides_autofill_when_the_resume_has_no_parsed_data(): void
    {
        Resume::factory()->unparsed()->create();

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('Autofill from resume');
    }
}
