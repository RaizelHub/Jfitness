<?php

namespace App\Providers;

use App\Policies\UserPolicy;
use App\Support\DisposableDatabase;
use Carbon\CarbonImmutable;
use GuzzleHttp\Client as HttpClient;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Resend\Client;
use Resend\Transporters\HttpTransporter;
use Resend\ValueObjects\ApiKey;
use Resend\ValueObjects\Transporter\BaseUri;
use Resend\ValueObjects\Transporter\Headers;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(Client::class, function (): Client {
            if ($this->app->environment('testing')) {
                throw new RuntimeException('The Resend client must be mocked in testing.');
            }

            return new Client(new HttpTransporter(
                new HttpClient(['connect_timeout' => 3, 'timeout' => 8]),
                BaseUri::from('api.resend.com'),
                Headers::withAuthorization(ApiKey::from(config('services.resend.key'))),
            ));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Gate::define('access-admin', [UserPolicy::class, 'accessAdmin']);
        Gate::define('access-member', [UserPolicy::class, 'accessMember']);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(! DisposableDatabase::configured());

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
