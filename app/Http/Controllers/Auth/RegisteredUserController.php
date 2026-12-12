<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Analysis;
use App\Models\LlmSetting;
use App\Models\Profile;
use App\Models\Resume;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = User::create($request->validated());

            if (User::count() === 1) {
                $this->claimUnownedData($user);
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    /**
     * Hand everything saved before accounts existed to the first user.
     */
    private function claimUnownedData(User $user): void
    {
        foreach ([Profile::class, LlmSetting::class, Resume::class, Analysis::class] as $model) {
            $model::withoutGlobalScope('owner')->whereNull('user_id')->toBase()->update(['user_id' => $user->id]);
        }
    }
}
