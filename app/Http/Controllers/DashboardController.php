<?php

namespace App\Http\Controllers;

use App\Models\Analysis;
use App\Models\LlmSetting;
use App\Models\Profile;
use App\Models\Resume;
use App\Models\TailoredResume;
use App\Services\JobAnalysis\ProfileSchema;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $profile = Profile::current()->mergedData();

        $verdictCounts = Analysis::query()
            ->selectRaw('verdict, count(*) as count')
            ->groupBy('verdict')
            ->pluck('count', 'verdict');

        return view('dashboard', [
            'totalAnalyses' => (int) $verdictCounts->sum(),
            'verdictCounts' => [
                'apply' => (int) ($verdictCounts['apply'] ?? 0),
                'caution' => (int) ($verdictCounts['caution'] ?? 0),
                'skip' => (int) ($verdictCounts['skip'] ?? 0),
            ],
            'tailoredResumeCount' => TailoredResume::whereHas('analysis')->count(),
            'completeness' => ProfileSchema::completeness($profile),
            'profileReady' => ProfileSchema::validate($profile)['ok'],
            'resume' => Resume::current(),
            'llmSetting' => LlmSetting::current(),
            'recentAnalyses' => Analysis::query()
                ->select(['id', 'job_title', 'job_text', 'verdict', 'model', 'created_at'])
                ->with(['tailoredResume:id,analysis_id'])
                ->latest('id')
                ->limit(5)
                ->get(),
        ]);
    }
}
