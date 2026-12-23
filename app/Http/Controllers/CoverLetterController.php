<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviseCoverLetterRequest;
use App\Http\Requests\UpdateCoverLetterRequest;
use App\Models\Analysis;
use App\Services\CoverLetter\CoverLetterGenerator;
use App\Services\CoverLetter\Docx\CoverLetterDocxBuilder;
use App\Services\CoverLetter\Pdf\CoverLetterPdfBuilder;
use App\Services\JobAnalysis\Exceptions\LlmRequestFailed;
use App\Services\JobAnalysis\Exceptions\MissingApiKey;
use App\Services\Resume\Exceptions\NoResumeUploaded;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class CoverLetterController extends Controller
{
    public function store(Analysis $analysis, CoverLetterGenerator $generator): RedirectResponse
    {
        try {
            $generator->generate($analysis);
        } catch (NoResumeUploaded $e) {
            return redirect()->route('profile.edit')->with('warning', $e->getMessage());
        } catch (MissingApiKey $e) {
            return redirect()->route('settings.edit')->with('warning', $e->getMessage());
        } catch (LlmRequestFailed $e) {
            report($e);

            return redirect()->route('analyses.show', $analysis)
                ->withErrors(['cover_letter' => 'Could not generate a cover letter. '.$e->getMessage()]);
        }

        return redirect()->route('analyses.cover-letter.show', $analysis);
    }

    public function show(Analysis $analysis): View
    {
        $coverLetter = $analysis->coverLetter;
        abort_if($coverLetter === null, 404);

        return view('analyses.cover-letter', [
            'analysis' => $analysis,
            'coverLetter' => $coverLetter,
        ]);
    }

    public function update(Analysis $analysis, UpdateCoverLetterRequest $request): RedirectResponse
    {
        $coverLetter = $analysis->coverLetter;
        abort_if($coverLetter === null, 404);

        $coverLetter->update(['content' => trim($request->validated('content'))]);

        return redirect()->route('analyses.cover-letter.show', $analysis)
            ->with('status', 'Cover letter updated.');
    }

    public function revise(Analysis $analysis, ReviseCoverLetterRequest $request, CoverLetterGenerator $generator): RedirectResponse
    {
        $coverLetter = $analysis->coverLetter;
        abort_if($coverLetter === null, 404);

        try {
            $generator->revise(
                $analysis,
                trim($request->validated('content') ?? $coverLetter->content),
                trim($request->validated('instructions')),
            );
        } catch (NoResumeUploaded $e) {
            return redirect()->route('profile.edit')->with('warning', $e->getMessage());
        } catch (MissingApiKey $e) {
            return redirect()->route('settings.edit')->with('warning', $e->getMessage());
        } catch (LlmRequestFailed $e) {
            report($e);

            return redirect()->to(route('analyses.cover-letter.show', $analysis).'#revise')
                ->withInput()
                ->withErrors(['instructions' => 'Could not revise the cover letter. '.$e->getMessage()]);
        }

        return redirect()->route('analyses.cover-letter.show', $analysis)
            ->with('status', 'Cover letter revised.');
    }

    public function download(Analysis $analysis, string $format, CoverLetterDocxBuilder $docx, CoverLetterPdfBuilder $pdf): Response
    {
        $coverLetter = $analysis->coverLetter;
        abort_if($coverLetter === null, 404);

        $slug = Str::slug($analysis->display_title ?: 'job').'-cover-letter';
        $title = $analysis->display_title.' — cover letter';
        [$body, $contentType] = match ($format) {
            'txt' => [$coverLetter->content, 'text/plain'],
            'docx' => [$docx->build($coverLetter->content, $title), 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'pdf' => [$pdf->build($coverLetter->content, $title), 'application/pdf'],
        };

        return response($body, 200, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'attachment; filename="'.$slug.'.'.$format.'"',
        ]);
    }

    public function destroy(Analysis $analysis): RedirectResponse
    {
        $analysis->coverLetter?->delete();

        return redirect()->route('analyses.show', $analysis)->with('status', 'Cover letter deleted.');
    }
}
