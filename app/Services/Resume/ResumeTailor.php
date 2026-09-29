<?php

namespace App\Services\Resume;

use App\Models\Analysis;
use App\Models\LlmSetting;
use App\Models\Resume;
use App\Models\TailoredResume;
use App\Services\JobAnalysis\Exceptions\LlmRequestFailed;
use App\Services\JobAnalysis\Exceptions\MissingApiKey;
use App\Services\JobAnalysis\ModelJsonParser;
use App\Services\JobAnalysis\Providers\LlmProviderFactory;
use App\Services\Resume\Exceptions\NoResumeUploaded;

/**
 * Rewrites the candidate's uploaded resume to align with one analysed job
 * posting, without changing its underlying skills, experience, or
 * education — see resources/prompts/resume-tailor.txt for the rules the
 * model is bound to.
 *
 * There is one tailored resume per analysis; tailoring the same analysis
 * again replaces the previous result.
 */
class ResumeTailor
{
    public function __construct(
        private LlmProviderFactory $providers,
        private TailorPromptBuilder $prompts,
        private ModelJsonParser $parser,
    ) {}

    /**
     * @throws NoResumeUploaded
     * @throws MissingApiKey
     * @throws LlmRequestFailed
     */
    public function tailor(Analysis $analysis): TailoredResume
    {
        $resume = Resume::current();
        if ($resume === null || trim((string) $resume->extracted_text) === '') {
            throw new NoResumeUploaded;
        }

        $settings = LlmSetting::current();
        if (! $settings->hasApiKey()) {
            throw new MissingApiKey;
        }

        $prompt = $this->prompts->build($resume->extracted_text, $analysis->job_text);
        $raw = $this->providers->make($settings->provider)->complete($prompt, $settings);

        $trimmed = trim($raw);
        if ($trimmed === '') {
            throw new LlmRequestFailed('The model returned an empty reply.');
        }

        $parsed = $this->parser->parse($raw);
        $sections = $parsed === null ? null : TailoredResumeSections::normalize($parsed);

        $tailoredResume = TailoredResume::updateOrCreate(
            ['analysis_id' => $analysis->id],
            [
                'resume_id' => $resume->id,
                'content' => $sections === null ? $trimmed : TailoredResumeTextRenderer::render($sections),
                'sections' => $sections,
                'raw' => $trimmed,
                'parse_error' => $sections === null ? 'The model did not return valid JSON.' : null,
                'provider' => $settings->provider,
                'model' => $settings->model,
            ],
        );

        // Any prior ATS score was calculated against the previous content and no longer applies.
        $tailoredResume->atsScore?->delete();

        return $tailoredResume;
    }
}
