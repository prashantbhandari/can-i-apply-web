<?php

namespace App\Http\Controllers;

use App\Http\Requests\UploadResumeRequest;
use App\Models\Profile;
use App\Models\Resume;
use App\Services\JobAnalysis\ProfileSchema;
use App\Services\Resume\ResumeParser;
use Illuminate\Http\RedirectResponse;

class ResumeController extends Controller
{
    public function store(UploadResumeRequest $request, ResumeParser $parser): RedirectResponse
    {
        $resume = $parser->store($request->file('resume'));

        if ($resume->parse_error !== null) {
            return redirect()->route('profile.edit')->with('warning', "Resume uploaded, but fields couldn't be auto-extracted: {$resume->parse_error}");
        }

        return redirect()->route('profile.edit')->with('status', 'Resume uploaded and parsed. Use "Autofill from resume" to bring its details into the form.');
    }

    public function destroy(): RedirectResponse
    {
        Resume::current()?->delete();

        return redirect()->route('profile.edit')->with('status', 'Resume removed.');
    }

    public function autofill(): RedirectResponse
    {
        $resume = Resume::current();

        if ($resume === null || $resume->parsed_data === null) {
            return redirect()->route('profile.edit')->with('warning', 'No parsed resume to autofill from yet.');
        }

        $filled = ProfileSchema::overlay(Profile::current()->mergedData(), $resume->parsed_data);

        return redirect()->route('profile.edit')
            ->withInput($filled)
            ->with('status', 'Autofilled from your resume — review the fields below, then Save.');
    }
}
