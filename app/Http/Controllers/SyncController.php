<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSyncedAnalysisRequest;
use App\Http\Requests\UpdateLlmSettingsRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\Analysis;
use App\Models\LlmSetting;
use App\Models\Profile;
use App\Services\JobAnalysis\AnalysisResult;
use App\Services\JobAnalysis\JobAnalyzer;
use App\Services\JobAnalysis\ProfileSchema;
use Illuminate\Http\JsonResponse;

/**
 * Lets the browser extension read and write the same profile and LLM
 * settings the web app uses. The API key is never exposed or accepted here.
 */
class SyncController extends Controller
{
    public function showProfile(): JsonResponse
    {
        return $this->profileResponse(Profile::current());
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $profile = Profile::current();
        $profile->update(['data' => ProfileSchema::merge($request->validated())]);

        return $this->profileResponse($profile);
    }

    public function showSettings(): JsonResponse
    {
        return $this->settingsResponse(LlmSetting::current());
    }

    public function updateSettings(UpdateLlmSettingsRequest $request): JsonResponse
    {
        $settings = LlmSetting::current();
        $settings->update(collect($request->validated())->except('api_key')->all());

        return $this->settingsResponse($settings);
    }

    /**
     * Save an analysis the extension has already run, so it can be dealt with
     * later in the web app. Saving the same page again updates its analysis
     * rather than adding a duplicate.
     */
    public function storeAnalysis(StoreSyncedAnalysisRequest $request, JobAnalyzer $analyzer): JsonResponse
    {
        $data = $request->validated();
        $result = AnalysisResult::normalize($data['result']);

        $attributes = [
            'job_title' => $analyzer->deriveTitle($data['job_title'] ?? null, $result),
            'source_url' => $data['source_url'] ?? null,
            'job_text' => $data['job_text'],
            'verdict' => $result['verdict'],
            'result' => $result,
            'raw' => $data['raw'] ?? null,
            'parse_error' => null,
            'provider' => $data['provider'],
            'model' => $data['model'],
            'profile_fingerprint' => sha1((string) json_encode(Profile::current()->mergedData())),
        ];

        $analysis = filled($attributes['source_url'])
            ? Analysis::query()->updateOrCreate(['source_url' => $attributes['source_url']], $attributes)
            : Analysis::create($attributes);

        return response()->json([
            'id' => $analysis->id,
            'url' => route('analyses.show', $analysis),
            'created' => $analysis->wasRecentlyCreated,
        ], $analysis->wasRecentlyCreated ? 201 : 200);
    }

    private function profileResponse(Profile $profile): JsonResponse
    {
        return response()->json([
            'data' => $profile->mergedData(),
            'updatedAt' => $profile->updated_at->toIso8601String(),
        ]);
    }

    private function settingsResponse(LlmSetting $settings): JsonResponse
    {
        return response()->json([
            'data' => [
                'provider' => $settings->provider,
                'model' => $settings->model,
                'preset' => $settings->preset,
                'baseUrl' => $settings->base_url,
            ],
            'updatedAt' => $settings->updated_at->toIso8601String(),
        ]);
    }
}
