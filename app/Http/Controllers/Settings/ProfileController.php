<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(): Response
    {
        return Inertia::render('settings/profile');
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request) {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $user->fill($request->validated());

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
                DB::table('contact_verifications')->where('user_id', $user->id)->delete();
            }

            $user->save();

            return $user;
        });

        $request->user()->refresh();

        if ($user->wasChanged('email')) {
            return to_route('verification.notice');
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return $user->hasVerifiedEmail() ? to_route($user->role->value.'.profile') : to_route('profile.edit');
    }

    public function destroy(): never
    {
        abort(403, 'Account records are retained. Contact the gym about account closure.');
    }
}
