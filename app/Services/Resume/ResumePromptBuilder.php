<?php

namespace App\Services\Resume;

/**
 * Builds the resume-parsing prompt from the resume's extracted text.
 */
final class ResumePromptBuilder
{
    public const MAX_RESUME_TEXT_LENGTH = 20000;

    public function build(string $resumeText): string
    {
        $template = file_get_contents(resource_path('prompts/resume-parse.txt'));

        return strtr($template, [
            '{{resumeText}}' => mb_substr($resumeText, 0, self::MAX_RESUME_TEXT_LENGTH),
        ]);
    }
}
