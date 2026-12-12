<?php

namespace App\Services\JobAnalysis;

use App\Models\Analysis;
use App\Models\LlmSetting;
use App\Models\Profile;
use App\Services\JobAnalysis\Exceptions\IncompleteProfile;
use App\Services\JobAnalysis\Exceptions\LlmRequestFailed;
use App\Services\JobAnalysis\Exceptions\MissingApiKey;
use App\Services\JobAnalysis\Providers\LlmProviderFactory;
use Illuminate\Support\Str;

/**
 * Analyses a pasted job description against the candidate profile.
 *
 * Loads the profile and LLM settings, builds the prompt, calls the provider,
 * parses the reply and saves an Analysis. A reply that is not valid JSON is
 * still saved (with its raw text and a parse error) so it can be inspected.
 */
class JobAnalyzer
{
    public function __construct(
        private LlmProviderFactory $providers,
        private PromptBuilder $prompts,
        private ModelJsonParser $parser,
    ) {}

    /**
     * @throws MissingApiKey
     * @throws IncompleteProfile
     * @throws LlmRequestFailed
     */
    public function analyze(string $jobText, ?string $jobTitle = null): Analysis
    {
        $analysis = $this->evaluate($jobText, $jobTitle);
        $analysis->save();

        return $analysis;
    }

    /**
     * The same analysis, left unsaved for the caller to keep or discard.
     *
     * @throws MissingApiKey
     * @throws IncompleteProfile
     * @throws LlmRequestFailed
     */
    public function evaluate(string $jobText, ?string $jobTitle = null): Analysis
    {
        $settings = LlmSetting::current();
        if (! $settings->hasApiKey()) {
            throw new MissingApiKey;
        }

        $profile = Profile::current()->mergedData();
        $validation = ProfileSchema::validate($profile);
        if (! $validation['ok']) {
            throw new IncompleteProfile($validation['errors']);
        }

        $prompt = $this->prompts->build($profile, $jobText);
        $raw = $this->providers->make($settings->provider)->complete($prompt, $settings);

        $parsed = $this->parser->parse($raw);
        $result = $parsed === null ? null : AnalysisResult::normalize($parsed);

        return new Analysis([
            'job_title' => $this->deriveTitle($jobTitle, $result),
            'job_text' => $jobText,
            'verdict' => $result['verdict'] ?? null,
            'result' => $result,
            'raw' => $raw,
            'parse_error' => $parsed === null ? 'could not parse JSON from model output' : null,
            'provider' => $settings->provider,
            'model' => $settings->model,
            'profile_fingerprint' => sha1((string) json_encode($profile)),
        ]);
    }

    /**
     * The title to persist: the caller-supplied title if any, otherwise a
     * title derived from the model's extracted role/company, otherwise null
     * (Analysis::displayTitle()'s first-line-of-posting fallback applies).
     *
     * @param  array<string, mixed>|null  $result
     */
    public function deriveTitle(?string $jobTitle, ?array $result): ?string
    {
        if (filled($jobTitle) || $result === null) {
            return $jobTitle;
        }

        $role = $result['role'] ?? null;
        $company = $result['company'] ?? null;

        $derived = match (true) {
            filled($role) && filled($company) => "{$role} at {$company}",
            filled($role) => $role,
            filled($company) => $company,
            default => null,
        };

        return $derived === null ? $jobTitle : Str::limit($derived, 200, '');
    }
}
