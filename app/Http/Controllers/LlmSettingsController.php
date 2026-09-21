<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateLlmSettingsRequest;
use App\Models\LlmSetting;
use App\Services\JobAnalysis\Exceptions\LlmRequestFailed;
use App\Services\JobAnalysis\Providers\LlmProviderFactory;
use App\Services\JobAnalysis\Providers\ProviderCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class LlmSettingsController extends Controller
{
    public function edit(): View
    {
        return view('settings.edit', [
            'settings' => LlmSetting::current(),
            'providers' => ProviderCatalog::PROVIDERS,
            'presets' => ProviderCatalog::OPENAI_PRESETS,
        ]);
    }

    public function update(UpdateLlmSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if (blank($data['api_key'] ?? null)) {
            unset($data['api_key']);
        }

        LlmSetting::current()->update($data);

        return redirect()->route('settings.edit')->with('status', 'Settings saved.');
    }

    /**
     * Send a trivial prompt with the saved settings to check the key works.
     */
    public function test(LlmProviderFactory $providers): RedirectResponse
    {
        $settings = LlmSetting::current();

        if (! $settings->hasApiKey()) {
            return back()->with('warning', 'Save an API key first.');
        }

        try {
            $reply = $providers->make($settings->provider)
                ->complete('Reply with the single word: pong', $settings, json: false);
        } catch (LlmRequestFailed $e) {
            return back()->with('warning', 'Connection failed. '.$e->getMessage());
        }

        return back()->with('status', 'Connected. The model replied: '.Str::limit(trim($reply), 80));
    }
}
