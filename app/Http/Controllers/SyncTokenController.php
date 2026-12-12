<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SyncTokenController extends Controller
{
    /**
     * Issue a new extension token, replacing any previous one. Only its hash
     * is stored, so it is shown once.
     */
    public function store(Request $request): RedirectResponse
    {
        $token = Str::random(48);

        $request->user()->forceFill(['sync_token' => hash('sha256', $token)])->save();

        return redirect()->route('settings.edit')->with('syncToken', $token);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['sync_token' => null])->save();

        return redirect()->route('settings.edit')->with('status', 'Extension token revoked.');
    }
}
