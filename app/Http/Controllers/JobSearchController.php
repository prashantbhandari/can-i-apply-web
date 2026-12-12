<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateCareerPagesRequest;
use App\Models\JobCandidate;
use App\Models\Profile;
use App\Services\JobAnalysis\Exceptions\IncompleteProfile;
use App\Services\JobAnalysis\Exceptions\LlmRequestFailed;
use App\Services\JobAnalysis\Exceptions\MissingApiKey;
use App\Services\JobAnalysis\JobAnalyzer;
use App\Services\JobSearch\JobSearcher;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class JobSearchController extends Controller
{
    /**
     * The most postings analysed in one go; each is one LLM call.
     */
    public const ANALYSE_LIMIT = 15;

    public function index(Request $request): View
    {
        return view('job-search.index', [
            'roles' => Profile::current()->mergedData()['experience']['targetRoles'],
            'careerPages' => $request->user()->career_pages ?? [],
            'pending' => JobCandidate::query()->where('status', JobCandidate::NEW)->latest('id')->get(),
            'checked' => JobCandidate::query()->where('status', '!=', JobCandidate::NEW)->latest('updated_at')->limit(50)->get(),
            'limit' => self::ANALYSE_LIMIT,
        ]);
    }

    public function store(Request $request, JobSearcher $searcher): RedirectResponse
    {
        if (Profile::current()->mergedData()['experience']['targetRoles'] === []) {
            return redirect()->route('profile.edit')->with('warning', 'Add at least one target role to search for jobs.');
        }

        $summary = $searcher->search($request->user()->career_pages ?? []);

        $redirect = redirect()->route('job-search.index')
            ->with('status', "{$summary['found']} matching postings found, {$summary['added']} new.")
            ->with('autoAnalyse', true);

        return $summary['failed'] === []
            ? $redirect
            : $redirect->with('warning', 'Could not reach: '.implode(', ', $summary['failed']).'.');
    }

    public function updateCareerPages(UpdateCareerPagesRequest $request): RedirectResponse
    {
        $request->user()->forceFill(['career_pages' => $request->validated('career_pages')])->save();

        return redirect()->route('job-search.index')->with('status', 'Career pages saved.');
    }

    /**
     * Analyse one found posting, keeping the analysis only if it says apply.
     */
    public function analyse(JobCandidate $candidate, JobAnalyzer $analyzer): JsonResponse
    {
        if ($candidate->status !== JobCandidate::NEW) {
            return response()->json(['verdict' => $candidate->verdict]);
        }

        try {
            $analysis = $analyzer->evaluate($candidate->jobText(), trim($candidate->title.($candidate->company ? " at {$candidate->company}" : '')));
        } catch (MissingApiKey|IncompleteProfile $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (LlmRequestFailed $e) {
            report($e);

            return response()->json(['message' => 'The analysis failed. '.$e->getMessage()], 502);
        }

        // An unreadable reply leaves the posting pending, to be tried again.
        if ($analysis->result === null) {
            return response()->json(['verdict' => null]);
        }

        if ($analysis->verdict === 'apply') {
            $analysis->source_url = $candidate->url;
            $analysis->save();
        }

        $candidate->update([
            'status' => $analysis->exists ? JobCandidate::SAVED : JobCandidate::REJECTED,
            'analysis_id' => $analysis->id,
            'verdict' => $analysis->verdict,
            'reason' => $analysis->result['headline'],
        ]);

        return response()->json(['verdict' => $analysis->verdict]);
    }
}
