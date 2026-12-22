<?php

namespace App\Services\JobChat;

use App\Models\JobChatMessage;
use App\Services\JobAnalysis\ProfileRenderer;
use Illuminate\Support\Collection;

/**
 * Builds the prompt for one question in the "ask about this job" chat: the
 * posting, the candidate's profile and resume, the earlier analysis and the
 * recent conversation, followed by the new question.
 */
final class JobChatPromptBuilder
{
    public const MAX_JOB_TEXT_LENGTH = 20000;

    public const MAX_RESUME_TEXT_LENGTH = 12000;

    public const MAX_HISTORY_MESSAGES = 12;

    public function __construct(private ProfileRenderer $profileRenderer) {}

    /**
     * @param  array<string, mixed>|null  $profile
     * @param  array<string, mixed>|null  $analysisResult
     * @param  Collection<int, JobChatMessage>  $history  oldest first
     */
    public function build(
        ?array $profile,
        ?string $resumeText,
        string $jobText,
        ?array $analysisResult,
        Collection $history,
        string $question,
    ): string {
        $template = file_get_contents(resource_path('prompts/job-chat.txt'));

        return strtr($template, [
            '{{profile}}' => $this->profileRenderer->render($profile),
            '{{resumeText}}' => filled($resumeText) ? mb_substr($resumeText, 0, self::MAX_RESUME_TEXT_LENGTH) : '(no resume uploaded)',
            '{{jobText}}' => mb_substr($jobText, 0, self::MAX_JOB_TEXT_LENGTH),
            '{{analysis}}' => $this->renderAnalysis($analysisResult),
            '{{history}}' => $this->renderHistory($history),
            '{{question}}' => $question,
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $result
     */
    private function renderAnalysis(?array $result): string
    {
        if ($result === null) {
            return '(not available)';
        }

        $lines = ['Verdict: '.($result['verdict'] ?? 'unknown')];
        if (filled($result['headline'] ?? null)) {
            $lines[] = 'Summary: '.$result['headline'];
        }

        foreach ($result['dealbreakers'] ?? [] as $row) {
            $label = $row['severity'] === 'absolute' ? 'Blocker' : 'Concern';
            $lines[] = "{$label}: {$row['issue']}".($row['evidence'] !== '' ? " (posting: \"{$row['evidence']}\")" : '');
        }

        if (filled($result['timezone_note'] ?? null)) {
            $lines[] = 'Time zone: '.$result['timezone_note'];
        }

        foreach ($result['gaps'] ?? [] as $row) {
            $lines[] = "Gap: {$row['point']}";
        }

        return implode("\n", $lines);
    }

    /**
     * @param  Collection<int, JobChatMessage>  $history
     */
    private function renderHistory(Collection $history): string
    {
        if ($history->isEmpty()) {
            return '(this is the first question)';
        }

        return $history
            ->take(-self::MAX_HISTORY_MESSAGES)
            ->map(fn (JobChatMessage $message): string => ($message->isFromUser() ? 'Candidate: ' : 'Assistant: ').$message->content)
            ->implode("\n\n");
    }
}
