<?php

namespace App\Services\AtsScore;

/**
 * Builds the ATS-scoring prompt from a tailored resume's text and the job
 * posting it was tailored for.
 */
final class AtsPromptBuilder
{
    public const MAX_RESUME_TEXT_LENGTH = 20000;

    public const MAX_JOB_TEXT_LENGTH = 20000;

    public function build(string $resumeContent, string $jobText): string
    {
        $template = file_get_contents(resource_path('prompts/ats-score.txt'));

        return strtr($template, [
            '{{resumeText}}' => mb_substr($resumeContent, 0, self::MAX_RESUME_TEXT_LENGTH),
            '{{jobText}}' => mb_substr($jobText, 0, self::MAX_JOB_TEXT_LENGTH),
        ]);
    }
}
