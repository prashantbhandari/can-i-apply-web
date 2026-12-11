<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnalyzeJobRequest;
use App\Http\Requests\UpdateAnalysisTitleRequest;
use App\Models\Analysis;
use App\Services\JobAnalysis\Exceptions\IncompleteProfile;
use App\Services\JobAnalysis\Exceptions\LlmRequestFailed;
use App\Services\JobAnalysis\Exceptions\MissingApiKey;
use App\Services\JobAnalysis\JobAnalyzer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class AnalysisController extends Controller
{
    public function index(): View
    {
        return view('analyses.index', [
            'analyses' => Analysis::query()
                ->select(['id', 'job_title', 'job_text', 'verdict', 'parse_error', 'model', 'created_at'])
                ->with(['tailoredResume:id,analysis_id', 'coverLetter:id,analysis_id'])
                ->latest('id')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('analyses.create');
    }

    public function store(AnalyzeJobRequest $request, JobAnalyzer $analyzer): RedirectResponse
    {
        return $this->runAnalysis($analyzer, $request->validated('job_text'), $request->validated('job_title'));
    }

    public function show(Analysis $analysis): View
    {
        return view('analyses.show', ['analysis' => $analysis]);
    }

    /**
     * Run the same posting again as a fresh analysis.
     */
    public function reanalyse(Analysis $analysis, JobAnalyzer $analyzer): RedirectResponse
    {
        return $this->runAnalysis($analyzer, $analysis->job_text, $analysis->job_title);
    }

    public function updateTitle(Analysis $analysis, UpdateAnalysisTitleRequest $request): RedirectResponse
    {
        $analysis->update(['job_title' => $request->validated('job_title')]);

        return back()->with('status', 'Title updated.');
    }

    public function destroy(Analysis $analysis): RedirectResponse
    {
        $analysis->delete();

        return redirect()->route('analyses.index')->with('status', 'Analysis deleted.');
    }

    private function runAnalysis(JobAnalyzer $analyzer, string $jobText, ?string $jobTitle): RedirectResponse
    {
        try {
            $analysis = $analyzer->analyze($jobText, $jobTitle);
        } catch (MissingApiKey $e) {
            return redirect()->route('settings.edit')->with('warning', $e->getMessage());
        } catch (IncompleteProfile $e) {
            return redirect()->route('profile.edit')->with('warning', $e->getMessage());
        } catch (LlmRequestFailed $e) {
            report($e);

            return back()->withInput()->withErrors(['analysis' => 'The analysis failed. '.$e->getMessage()]);
        }

        return redirect()->route('analyses.show', $analysis);
    }
}
