<?php

namespace App\Services\Resume;

/**
 * Builds the resume-tailoring prompt from the candidate's resume text and
 * the target job posting.
 */
final class TailorPromptBuilder
{
    public const MAX_RESUME_TEXT_LENGTH = 20000;

    public const MAX_JOB_TEXT_LENGTH = 20000;

    public function build(string $resumeText, string $jobText): string
    {
        $template = file_get_contents(resource_path('prompts/resume-tailor.txt'));

        return strtr($template, [
            '{{resumeText}}' => mb_substr($resumeText, 0, self::MAX_RESUME_TEXT_LENGTH),
            '{{jobText}}' => mb_substr($jobText, 0, self::MAX_JOB_TEXT_LENGTH),
        ]);
    }
}
