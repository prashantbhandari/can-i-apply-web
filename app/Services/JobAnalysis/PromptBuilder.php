<?php

namespace App\Services\JobAnalysis;

/**
 * Builds the analysis prompt from the candidate profile and the job text.
 *
 * The template lives in resources/prompts/job-analysis.txt and is a verbatim
 * copy of the browser extension's PROMPT_TEMPLATE, so both surfaces judge a
 * posting the same way.
 */
final class PromptBuilder
{
    public const MAX_JOB_TEXT_LENGTH = 20000;

    public function __construct(private ProfileRenderer $profileRenderer) {}

    /**
     * @param  array<string, mixed>|null  $profile
     */
    public function build(?array $profile, string $jobText): string
    {
        $template = file_get_contents(resource_path('prompts/job-analysis.txt'));

        // strtr substitutes in a single pass, so placeholder-like text inside
        // the profile or the posting is never expanded a second time.
        return strtr($template, [
            '{{profile}}' => $this->profileRenderer->render($profile),
            '{{jobText}}' => mb_substr($jobText, 0, self::MAX_JOB_TEXT_LENGTH),
        ]);
    }
}
