<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use App\Services\AccountMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(RouteServiceProvider::HOME);
        }

        if (! $request->user()->email) {
            return redirect()->route('profile.edit');
        }

        if (! AccountMail::send(fn () => $request->user()->sendEmailVerificationNotification())) {
            return redirect()->route('verification.notice')->with('status', 'verification-failed');
        }

        return back()->with('status', 'verification-link-sent');
    }
}
