<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Middleware\MobileMember;
use App\Http\Requests\Mobile\AuthRequest;
use App\Http\Responses\MobileResponse;
use App\Services\ContactVerification;
use App\Services\MobileAuthentication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function register(AuthRequest $request, MobileAuthentication $auth): JsonResponse
    {
        $auth->register($request->validated());

        return MobileResponse::data(['message' => 'Sign in to continue. If verification is required, check your email.'], 202);
    }

    public function login(AuthRequest $request, MobileAuthentication $auth): JsonResponse
    {
        $result = $auth->login($request->validated());

        return match ($result) {
            'invalid_credentials' => MobileResponse::error($result, 'The sign-in details are incorrect.', 401),
            'two_factor_required' => MobileResponse::error($result, 'Enter a valid authenticator or recovery code.', 422),
            default => MobileResponse::data($result),
        };
    }

    public function verifyEmail(AuthRequest $request, ContactVerification $verification): JsonResponse
    {
        $user = $request->user();
        $verified = DB::transaction(function () use ($user, $request, $verification): bool {
            if (! $verification->verify($user, $request->validated('code'), acceptPreviouslyVerified: false)) {
                return false;
            }

            $user->tokens()->whereJsonContains('abilities', MobileMember::VERIFY)->delete();

            return true;
        }, attempts: 3);

        return $verified
            ? MobileResponse::data(['message' => 'Email verified. Sign in to continue.'])
            : MobileResponse::error('invalid_verification_code', 'The verification code is invalid or expired.', 422);
    }

    public function resendOtp(Request $request, ContactVerification $verification): JsonResponse
    {
        return $verification->send($request->user())
            ? MobileResponse::data(['message' => 'A new verification code was requested.'], 202)
            : MobileResponse::error('verification_unavailable', 'A new code is temporarily unavailable. Try again in a minute.', 429)->header('Retry-After', '60');
    }

    public function forgotPassword(AuthRequest $request, MobileAuthentication $auth): JsonResponse
    {
        $auth->requestPasswordReset($request->validated('email'));

        return MobileResponse::data(['message' => 'If an account matches that address, password reset instructions will be sent.'], 202);
    }

    public function resetPassword(AuthRequest $request, MobileAuthentication $auth): Response|JsonResponse
    {
        return $auth->resetPassword($request->validated())
            ? response()->noContent()
            : MobileResponse::error('invalid_reset_token', 'The reset link is invalid or expired.', 422);
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
