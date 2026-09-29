<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateTailoredResumeRequest;
use App\Models\Analysis;
use App\Services\JobAnalysis\Exceptions\LlmRequestFailed;
use App\Services\JobAnalysis\Exceptions\MissingApiKey;
use App\Services\Resume\Docx\TailoredResumeDocxBuilder;
use App\Services\Resume\Exceptions\NoResumeUploaded;
use App\Services\Resume\Pdf\TailoredResumePdfBuilder;
use App\Services\Resume\ResumeTailor;
use App\Services\Resume\TailoredResumeTextParser;
use App\Services\Resume\TailoredResumeTextRenderer;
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

        return view('analyses.tailored-resume', [
            'analysis' => $analysis,
            'tailoredResume' => $tailoredResume,
            'atsScore' => $tailoredResume->atsScore,
        ]);
    }

    public function update(Analysis $analysis, UpdateTailoredResumeRequest $request): RedirectResponse
    {
        $tailoredResume = $analysis->tailoredResume;
        abort_if($tailoredResume === null, 404);

        $text = $request->validated('content');
        $sections = TailoredResumeTextParser::parse($text);

        $tailoredResume->update([
            'content' => $sections !== null ? TailoredResumeTextRenderer::render($sections) : $text,
            'sections' => $sections,
            'parse_error' => $sections === null ? 'Could not detect any resume sections in the edited text.' : null,
        ]);

        // Any prior ATS score was calculated against the previous content and no longer applies.
        $tailoredResume->atsScore?->delete();

        return redirect()->route('analyses.tailored-resume.show', $analysis)
            ->with('status', 'Tailored resume updated.');
    }

    public function download(Analysis $analysis, string $format, TailoredResumeDocxBuilder $docx, TailoredResumePdfBuilder $pdf): RedirectResponse|Response
    {
        $tailoredResume = $analysis->tailoredResume;
        abort_if($tailoredResume === null, 404);

        if ($format !== 'txt' && $tailoredResume->sections === null) {
            return redirect()->route('analyses.tailored-resume.show', $analysis)
                ->with('warning', 'Regenerate this tailored resume to enable Word and PDF downloads.');
        }

        $slug = Str::slug($analysis->display_title ?: 'tailored-resume');
        [$body, $contentType] = match ($format) {
            'txt' => [$tailoredResume->content, 'text/plain'],
            'docx' => [$docx->build($tailoredResume->sections, $analysis->display_title), 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'pdf' => [$pdf->build($tailoredResume->sections, $analysis->display_title), 'application/pdf'],
        };

        return response($body, 200, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'attachment; filename="'.$slug.'.'.$format.'"',
        ]);
    }

    public function destroy(Analysis $analysis): RedirectResponse
    {
        $analysis->tailoredResume?->delete();

        return redirect()->route('analyses.show', $analysis)->with('status', 'Tailored resume deleted.');
    }
}
