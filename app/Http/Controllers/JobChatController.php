<?php

namespace App\Http\Controllers;

use App\Http\Requests\AskJobQuestionRequest;
use App\Models\Analysis;
use App\Services\JobAnalysis\Exceptions\LlmRequestFailed;
use App\Services\JobAnalysis\Exceptions\MissingApiKey;
use App\Services\JobChat\JobChatResponder;
use Illuminate\Http\RedirectResponse;

class JobChatController extends Controller
{
    public function store(Analysis $analysis, AskJobQuestionRequest $request, JobChatResponder $responder): RedirectResponse
    {
        try {
            $responder->ask($analysis, trim($request->validated('question')));
        } catch (MissingApiKey $e) {
            return redirect()->route('settings.edit')->with('warning', $e->getMessage());
        } catch (LlmRequestFailed $e) {
            report($e);

            return redirect()->to(route('analyses.show', $analysis).'#job-chat')
                ->withInput()
                ->withErrors(['question' => 'Could not get an answer. '.$e->getMessage()]);
        }

        return redirect()->to(route('analyses.show', $analysis).'#job-chat');
    }

    public function destroy(Analysis $analysis): RedirectResponse
    {
        $analysis->chatMessages()->delete();

        return redirect()->to(route('analyses.show', $analysis).'#job-chat')->with('status', 'Conversation cleared.');
    }
}
