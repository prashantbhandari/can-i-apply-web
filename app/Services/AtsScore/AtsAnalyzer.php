<?php

namespace App\Services\AtsScore;

use App\Models\AtsScore;
use App\Models\LlmSetting;
use App\Models\TailoredResume;
use App\Services\JobAnalysis\Exceptions\LlmRequestFailed;
use App\Services\JobAnalysis\Exceptions\MissingApiKey;
use App\Services\JobAnalysis\ModelJsonParser;
use App\Services\JobAnalysis\Providers\LlmProviderFactory;

/**
 * Scores how well a tailored resume's current text would pass an ATS
 * screening for the job posting it was tailored for — a second, independent
 * LLM pass that evaluates the output of ResumeTailor rather than generating
 * it.
 *
 * There is one ATS score per tailored resume; scoring it again replaces the
 * previous result.
 */
class AtsAnalyzer
{
    public function __construct(
        private LlmProviderFactory $providers,
        private AtsPromptBuilder $prompts,
        private ModelJsonParser $parser,
    ) {}

    /**
     * @throws MissingApiKey
     * @throws LlmRequestFailed
     */
    public function analyze(TailoredResume $tailoredResume): AtsScore
    {
        $settings = LlmSetting::current();
        if (! $settings->hasApiKey()) {
            throw new MissingApiKey;
        }

        $prompt = $this->prompts->build($tailoredResume->content, $tailoredResume->analysis->job_text);
        $raw = $this->providers->make($settings->provider)->complete($prompt, $settings);

        $trimmed = trim($raw);
        if ($trimmed === '') {
            throw new LlmRequestFailed('The model returned an empty reply.');
        }

        $parsed = $this->parser->parse($raw);
        $result = $parsed === null ? null : AtsScoreResult::normalize($parsed);

        if ($result !== null) {
            $result['missing_keywords'] = $this->dropKeywordsPresentInResume($result['missing_keywords'], $tailoredResume->content);
        }

        return AtsScore::updateOrCreate(
            ['tailored_resume_id' => $tailoredResume->id],
            [
                'score' => $result['score'] ?? null,
                'breakdown' => $result,
                'raw' => $trimmed,
                'parse_error' => $result === null ? 'The model did not return valid JSON.' : null,
                'provider' => $settings->provider,
                'model' => $settings->model,
            ],
        );
    }

    /**
     * The model sometimes lists a keyword as missing despite it literally
     * appearing in the resume text (e.g. inside a densely packed skills
     * line it didn't cross-reference). A keyword that is provably present
     * cannot be missing, regardless of what the model concluded.
     *
     * @param  list<array{keyword: string, importance: string}>  $missingKeywords
     * @return list<array{keyword: string, importance: string}>
     */
    private function dropKeywordsPresentInResume(array $missingKeywords, string $resumeContent): array
    {
        $haystack = mb_strtolower($resumeContent);

        return array_values(array_filter(
            $missingKeywords,
            fn (array $row): bool => ! str_contains($haystack, mb_strtolower($row['keyword'])),
        ));
    }
}
