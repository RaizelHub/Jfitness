<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Http\Middleware\SerializePasswordReset;
use App\Http\Responses\PasswordRecoveryFailed;
use App\Http\Responses\PasswordRecoveryRequested;
use App\Http\Responses\PortalLoginResponse;
use App\Http\Responses\PortalLogoutResponse;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetResponse;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\LogoutResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LoginResponse::class, PortalLoginResponse::class);
        $this->app->singleton(LogoutResponse::class, PortalLogoutResponse::class);
        $this->app->bind(SuccessfulPasswordResetLinkRequestResponse::class, PasswordRecoveryRequested::class);
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, PasswordRecoveryRequested::class);
        $this->app->bind(FailedPasswordResetResponse::class, PasswordRecoveryFailed::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();

        $this->app->booted(function (): void {
            if (! $this->app->routesAreCached()) {
                foreach (Route::getRoutes()->getRoutes() as $route) {
                    if (in_array($route->getName(), ['password.email', 'password.update'], true)) {
                        $route->middleware('throttle:password-recovery');
                    }
                    if ($route->getName() === 'password.update') {
                        $route->middleware(SerializePasswordReset::class);
                    }
                }
            }
        });

        Event::listen(Login::class, function (): void {
            if (request()->hasSession()) {
                request()->session()->forget('url.intended');
            }
        });
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(function (Request $request) {
            $response = Inertia::render('auth/reset-password', [
                'email' => $request->email,
                'token' => $request->route('token'),
                'passwordRules' => Password::defaults()->toPasswordRulesString(),
            ])->toResponse($request);
            $response->headers->set('Referrer-Policy', 'no-referrer');
            $response->headers->set('Cache-Control', 'private, no-store');

            return $response;
        });

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::registerView(fn () => Inertia::render('auth/register', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/two-factor-challenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/confirm-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $email = $request->input(Fortify::username());
            $throttleKey = Str::transliterate(Str::lower(is_string($email) ? $email : '').'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('passkeys', function (Request $request) {
            return Limit::perMinute(10)->by(
                ($request->input('credential.id') ?: $request->session()->getId()).'|'.$request->ip(),
            );
        });

        RateLimiter::for('verify-contact', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id));
        RateLimiter::for('password-recovery', function (Request $request): array {
            $email = $request->input(Fortify::email());

            return [
                Limit::perMinute(6)->by('ip|'.$request->ip()),
                Limit::perHour(12)->by('email|'.hash('sha256', is_string($email) ? Str::lower(trim($email)) : '')),
            ];
        });
        RateLimiter::for('resend-contact', fn (Request $request) => Limit::perHour(5)->by($request->user()?->id));

        RateLimiter::for('mobile-identity', function (Request $request): array {
            $email = $request->input('email');
            $address = hash('sha256', is_string($email) ? Str::lower(trim($email)) : '');
            $ip = (string) $request->ip();

            return [
                Limit::perMinute(20)->by('ip:'.$ip),
                Limit::perMinute(5)->by('identity:'.$address.'|'.$ip),
                Limit::perHour(30)->by('account:'.$address),
            ];
        });
    }
}
