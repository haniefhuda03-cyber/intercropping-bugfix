<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use App\Services\AccountMail;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.form', ['mode' => 'register', 'title' => 'Daftar', 'action' => 'register']);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(ProfileUpdateRequest::identityRules() + [
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);
        $user = User::create($data);
        Auth::login($user);
        $request->session()->regenerate();
        if (! AccountMail::send(fn () => event(new Registered($user)))) {
            return redirect()->route('verification.notice')->with('status', 'verification-failed');
        }

        return redirect(RouteServiceProvider::HOME);
    }
}
