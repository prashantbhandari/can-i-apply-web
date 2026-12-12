<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class PasswordController extends Controller
{
    /**
     * Change the password and sign out the user's other sessions.
     */
    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $password = $request->validated('password');

        $request->user()->update(['password' => $password]);
        Auth::logoutOtherDevices($password);
        $request->session()->regenerate();

        return redirect()->route('settings.edit')->with('status', 'Password changed.');
    }
}
