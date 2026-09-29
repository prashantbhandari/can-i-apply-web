<?php

namespace App\Http\Controllers;

use App\Models\Analysis;
use App\Services\AtsScore\AtsAnalyzer;
use App\Services\JobAnalysis\Exceptions\LlmRequestFailed;
use App\Services\JobAnalysis\Exceptions\MissingApiKey;
use Illuminate\Http\RedirectResponse;

class AtsScoreController extends Controller
{
    public function store(Analysis $analysis, AtsAnalyzer $analyzer): RedirectResponse
    {
        $tailoredResume = $analysis->tailoredResume;
        abort_if($tailoredResume === null, 404);

        try {
            $analyzer->analyze($tailoredResume);
        } catch (MissingApiKey $e) {
            return redirect()->route('settings.edit')->with('warning', $e->getMessage());
        } catch (LlmRequestFailed $e) {
            report($e);

            return redirect()->route('analyses.tailored-resume.show', $analysis)
                ->withErrors(['ats_score' => 'Could not calculate an ATS score. '.$e->getMessage()]);
        }

        return redirect()->route('analyses.tailored-resume.show', $analysis);
    }

    public function destroy(Analysis $analysis): RedirectResponse
    {
        $analysis->tailoredResume?->atsScore?->delete();

        return redirect()->route('analyses.tailored-resume.show', $analysis)
            ->with('status', 'ATS score removed.');
    }
}
