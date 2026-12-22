<?php

namespace App\Services\JobChat;

use App\Models\Analysis;
use App\Models\JobChatMessage;
use App\Models\LlmSetting;
use App\Models\Profile;
use App\Models\Resume;
use App\Services\JobAnalysis\Exceptions\LlmRequestFailed;
use App\Services\JobAnalysis\Exceptions\MissingApiKey;
use App\Services\JobAnalysis\Providers\LlmProviderFactory;
use Illuminate\Support\Facades\DB;

/**
 * Answers a candidate's question about one analysed job posting — see
 * resources/prompts/job-chat.txt for how the model is told to answer.
 *
 * The question and the answer are saved together only once the model has
 * replied, so a failed request leaves no unanswered question in the thread.
 */
class JobChatResponder
{
    public function __construct(
        private LlmProviderFactory $providers,
        private JobChatPromptBuilder $prompts,
    ) {}

    /**
     * @throws MissingApiKey
     * @throws LlmRequestFailed
     */
    public function ask(Analysis $analysis, string $question): JobChatMessage
    {
        $settings = LlmSetting::current();
        if (! $settings->hasApiKey()) {
            throw new MissingApiKey;
        }

        $prompt = $this->prompts->build(
            Profile::current()->mergedData(),
            Resume::current()?->extracted_text,
            $analysis->job_text,
            $analysis->result,
            $analysis->chatMessages()->oldest('id')->get(),
            $question,
        );

        $answer = trim($this->providers->make($settings->provider)->complete($prompt, $settings, json: false));
        if ($answer === '') {
            throw new LlmRequestFailed('The model returned an empty reply.');
        }

        return DB::transaction(function () use ($analysis, $question, $answer, $settings): JobChatMessage {
            $analysis->chatMessages()->create(['role' => JobChatMessage::ROLE_USER, 'content' => $question]);

            return $analysis->chatMessages()->create([
                'role' => JobChatMessage::ROLE_ASSISTANT,
                'content' => $answer,
                'provider' => $settings->provider,
                'model' => $settings->model,
            ]);
        });
    }
}
