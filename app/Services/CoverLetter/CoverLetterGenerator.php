<?php

namespace App\Services\CoverLetter;

use App\Models\Analysis;
use App\Models\CoverLetter;
use App\Models\LlmSetting;
use App\Models\Resume;
use App\Services\JobAnalysis\Exceptions\LlmRequestFailed;
use App\Services\JobAnalysis\Exceptions\MissingApiKey;
use App\Services\JobAnalysis\Providers\LlmProviderFactory;
use App\Services\Resume\Exceptions\NoResumeUploaded;
use Closure;

/**
 * Writes a cover letter for one analysed job posting from the candidate's
 * uploaded resume, or revises the existing one as the candidate asks — see
 * resources/prompts/cover-letter.txt and cover-letter-revision.txt for the
 * rules the model is bound to.
 *
 * There is one cover letter per analysis; generating or revising
 * replaces the previous result.
 */
class CoverLetterGenerator
{
    public function __construct(
        private LlmProviderFactory $providers,
        private CoverLetterPromptBuilder $prompts,
    ) {}

    /**
     * @throws NoResumeUploaded
     * @throws MissingApiKey
     * @throws LlmRequestFailed
     */
    public function generate(Analysis $analysis): CoverLetter
    {
        return $this->write($analysis, fn (string $resumeText): string => $this->prompts->build($resumeText, $analysis->job_text));
    }

    /**
     * @throws NoResumeUploaded
     * @throws MissingApiKey
     * @throws LlmRequestFailed
     */
    public function revise(Analysis $analysis, string $currentLetter, string $instructions): CoverLetter
    {
        return $this->write($analysis, fn (string $resumeText): string => $this->prompts->buildRevision(
            $resumeText,
            $analysis->job_text,
            $currentLetter,
            $instructions,
        ));
    }

    /**
     * @param  Closure(string): string  $buildPrompt  receives the resume text
     *
     * @throws NoResumeUploaded
     * @throws MissingApiKey
     * @throws LlmRequestFailed
     */
    private function write(Analysis $analysis, Closure $buildPrompt): CoverLetter
    {
        $resume = Resume::current();
        if ($resume === null || trim((string) $resume->extracted_text) === '') {
            throw new NoResumeUploaded('Upload a resume before generating a cover letter.');
        }

        $settings = LlmSetting::current();
        if (! $settings->hasApiKey()) {
            throw new MissingApiKey;
        }

        $prompt = $buildPrompt($resume->extracted_text);
        $content = trim($this->providers->make($settings->provider)->complete($prompt, $settings, json: false));

        if ($content === '') {
            throw new LlmRequestFailed('The model returned an empty reply.');
        }

        return CoverLetter::updateOrCreate(
            ['analysis_id' => $analysis->id],
            [
                'resume_id' => $resume->id,
                'content' => $content,
                'provider' => $settings->provider,
                'model' => $settings->model,
            ],
        );
    }
}
