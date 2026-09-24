<?php

namespace App\Http\Controllers;

use App\Models\Analysis;
use App\Services\JobAnalysis\Exceptions\LlmRequestFailed;
use App\Services\JobAnalysis\Exceptions\MissingApiKey;
use App\Services\Resume\Exceptions\NoResumeUploaded;
use App\Services\Resume\ResumeTailor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class TailoredResumeController extends Controller
{
    public function store(Analysis $analysis, ResumeTailor $tailor): RedirectResponse
    {
        try {
            $tailor->tailor($analysis);
        } catch (NoResumeUploaded $e) {
            return redirect()->route('profile.edit')->with('warning', $e->getMessage());
        } catch (MissingApiKey $e) {
            return redirect()->route('settings.edit')->with('warning', $e->getMessage());
        } catch (LlmRequestFailed $e) {
            report($e);

            return redirect()->route('analyses.show', $analysis)
                ->withErrors(['tailored_resume' => 'Could not generate a tailored resume. '.$e->getMessage()]);
        }

        return redirect()->route('analyses.tailored-resume.show', $analysis);
    }

    public function show(Analysis $analysis): View
    {
        $tailoredResume = $analysis->tailoredResume;
        abort_if($tailoredResume === null, 404);

        return view('analyses.tailored-resume', ['analysis' => $analysis, 'tailoredResume' => $tailoredResume]);
    }

    public function download(Analysis $analysis): Response
    {
        $tailoredResume = $analysis->tailoredResume;
        abort_if($tailoredResume === null, 404);

        $filename = Str::slug($analysis->display_title ?: 'tailored-resume').'.txt';

        return response($tailoredResume->content, 200, [
            'Content-Type' => 'text/plain',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function destroy(Analysis $analysis): RedirectResponse
    {
        $analysis->tailoredResume?->delete();

        return redirect()->route('analyses.show', $analysis)->with('status', 'Tailored resume deleted.');
    }
}
