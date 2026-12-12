<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Http\Responses\MobileResponse;
use App\Models\Member;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

final class MobileMember
{
    public const ACCESS = 'mobile:member';

    public const VERIFY = 'mobile:verify';

    public static function account(Request $request): Member
    {
        return $request->user()->member ?? abort(403);
    }

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next, string $scope = 'verified'): Response
    {
        $user = $request->user();
        $token = $user instanceof User ? $user->currentAccessToken() : null;
        if (! $token instanceof PersonalAccessToken || $request->bearerToken() === null) {
            return MobileResponse::error('unauthenticated', 'Sign in to continue.', 401);
        }

        if ($user->role !== UserRole::Member || $user->member === null || $user->member->archived_at !== null
            || (! in_array(self::ACCESS, $token->abilities ?? [], true) && ! in_array(self::VERIFY, $token->abilities ?? [], true))) {
            return MobileResponse::error('forbidden', 'You cannot access this resource.', 403);
        }

        if ($scope === 'verified' && (! $user->hasVerifiedEmail() || ! in_array(self::ACCESS, $token->abilities, true))) {
            return MobileResponse::error('verification_required', 'Verify your email, then sign in again.', 403);
        }

        if ($scope === 'verification' && ($user->hasVerifiedEmail() || ! in_array(self::VERIFY, $token->abilities, true))) {
            return MobileResponse::error('verification_unavailable', 'Sign in again to continue.', 403);
        }

        return $next($request);
    }
}
