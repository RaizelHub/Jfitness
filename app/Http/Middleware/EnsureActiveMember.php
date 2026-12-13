<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveMember
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! config('jfitness.legacy_member_web', false)) {
            abort_if($request->routeIs('register', 'register.store'), 404);
            if ($user?->role === UserRole::Member) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return $request->expectsJson() ? response()->json(['message' => 'This area is for gym administrators.'], 403) : to_route('home');
            }
        }

        if ($user?->role === UserRole::Member && $user->member()->whereNotNull('archived_at')->exists()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => 'This member account is archived.'], 403)
                : to_route('login')->withErrors(['email' => 'This member account is archived.']);
        }

        return $next($request);
    }
}
