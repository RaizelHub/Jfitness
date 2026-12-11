<?php

namespace App\Http\Controllers;

use App\Services\ContactVerification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ContactVerificationController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        return $user->hasVerifiedEmail()
            ? to_route($user->role->dashboardRoute())
            : Inertia::render('auth/verify-email', ['status' => $request->session()->get('status')]);
    }

    public function send(Request $request, ContactVerification $verification): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return to_route($user->role->dashboardRoute());
        }

        if (! $verification->send($user)) {
            return to_route('verification.notice')->withErrors(['resend' => 'A code could not be sent. Wait a minute before trying again.']);
        }

        return to_route('verification.notice')->with('status', 'A new code was sent to your email address.');
    }

    public function verify(Request $request, ContactVerification $verification): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return to_route($user->role->dashboardRoute());
        }

        $input = $request->validate(['code' => ['required', 'string', 'regex:/\A[0-9]{6}\z/']]);

        if (! $verification->verify($user, $input['code'])) {
            return to_route('verification.notice')->withErrors(['code' => 'This code is invalid, expired, or has no attempts left. Request a new code if needed.']);
        }

        $request->session()->regenerate();

        return to_route($user->role->dashboardRoute());
    }
}
