<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Models\Profile;
use App\Models\Resume;
use App\Services\JobAnalysis\ProfileSchema;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ProfileController extends Controller
{
    public function edit(): View
    {
        $profile = Profile::current()->mergedData();

        return view('profile.edit', [
            'profile' => $profile,
            'enums' => ProfileSchema::ENUMS,
            'countries' => ProfileSchema::COUNTRY_SUGGESTIONS,
            'timezones' => ProfileSchema::TIMEZONE_SUGGESTIONS,
            'completeness' => ProfileSchema::completeness($profile),
            'validation' => ProfileSchema::validate($profile),
            'resume' => Resume::current(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $profile = ProfileSchema::merge($request->validated());
        Profile::current()->update(['data' => $profile]);

        $missing = count(ProfileSchema::validate($profile)['errors']);

        return redirect()->route('profile.edit')->with('profile_saved', [
            'ok' => $missing === 0,
            'message' => $missing === 0
                ? 'Saved.'
                : "Saved — but {$missing} required field(s) still missing.",
        ]);
    }
}
