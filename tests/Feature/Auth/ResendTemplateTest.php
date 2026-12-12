<?php

use App\Models\User;
use App\Services\ContactVerification;
use App\Services\ResendTemplateMail;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Resend\Client;
use Resend\Transporters\HttpTransporter;
use Resend\ValueObjects\ApiKey;
use Resend\ValueObjects\Transporter\BaseUri;
use Resend\ValueObjects\Transporter\Headers;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'mail.default' => 'resend',
        'contact.verification_mailer' => 'resend',
        'mail.from.address' => 'onboarding@resend.dev',
        'mail.from.name' => 'JFitness',
        'services.resend.key' => 'synthetic-api-key',
        'services.resend.templates.verification' => 'verification-test',
        'services.resend.templates.welcome' => 'welcome-test',
        'services.resend.welcome_requires_dashboard_url' => false,
    ]);
});

function fakeResendTransport(array $responses, array &$history): void
{
    $stack = HandlerStack::create(new MockHandler($responses));
    $stack->push(Middleware::history($history));
    app()->instance(Client::class, new Client(new HttpTransporter(
        new HttpClient(['handler' => $stack]),
        BaseUri::from('api.resend.com'),
        Headers::withAuthorization(ApiKey::from('synthetic-api-key')),
    )));
}

function resendJson(array $body, int $status = 200): Response
{
    return new Response($status, ['Content-Type' => 'application/json'], json_encode($body, JSON_THROW_ON_ERROR));
}

function acceptedResendEmail(): Response
{
    return resendJson(['id' => '00000000-0000-4000-8000-000000000006']);
}

function resendEnvelope(array $history, int $index): array
{
    return json_decode((string) $history[$index]['request']->getBody(), true, flags: JSON_THROW_ON_ERROR);
}

it('sends both synthetic templates to one explicit recipient without creating accounts', function () {
    $history = [];
    fakeResendTransport([acceptedResendEmail(), acceptedResendEmail()], $history);

    $this->artisan('jfitness:email-test', ['template' => 'all', '--to' => 'owner@example.test'])
        ->expectsOutputToContain('verification: Resend accepted the request. Email ID')
        ->expectsOutputToContain('welcome: Resend accepted the request. Email ID')
        ->assertSuccessful();

    expect($history)->toHaveCount(2);
    $first = resendEnvelope($history, 0);
    $second = resendEnvelope($history, 1);

    expect($history[0]['request']->getUri()->getPath())->toBe('/emails')
        ->and($first['from'])->toContain('JFitness')->toContain('onboarding@resend.dev')
        ->and($first['to'])->toBe(['owner@example.test'])
        ->and($first['template']['id'])->toBe('verification-test')
        ->and($first['template']['variables']['MEMBER_NAME'])->toBe('Synthetic JFitness Member')
        ->and($first['template']['variables']['OTP_CODE'])->toMatch('/\A0[0-9]{5}\z/')
        ->and($first['template']['variables']['EXPIRY_MINUTES'])->toBe(10)
        ->and($first)->not->toHaveKey('html')
        ->and($second['to'])->toBe(['owner@example.test'])
        ->and($second['template'])->toBe(['id' => 'welcome-test', 'variables' => [
            'MEMBER_NAME' => 'Synthetic JFitness Member', 'MEMBER_NUMBER' => 'JF-TEST',
        ]]);
    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('members', 0);
});

it('rejects a missing or multi-address recipient and missing template configuration before making a request', function () {
    $history = [];
    fakeResendTransport([], $history);

    $this->artisan('jfitness:email-test', ['template' => 'verification'])->assertExitCode(2);
    $this->artisan('jfitness:email-test', ['template' => 'all', '--to' => 'a@example.test,b@example.test'])->assertExitCode(2);
    $mail = app(ResendTemplateMail::class);
    expect($mail->welcome("owner@example.test\r\nBcc: other@example.test", 'Synthetic Member', 'JF-TEST')['error'])
        ->toBe('Enter one valid recipient email address.');
    config(['services.resend.templates.welcome' => null]);
    $this->artisan('jfitness:email-test', ['template' => 'welcome', '--to' => 'owner@example.test'])
        ->expectsOutputToContain('The template ID or API key is missing or invalid.')->assertFailed();

    expect($history)->toBeEmpty();
});

it('blocks the email command outside local and approved testing environments', function () {
    $history = [];
    fakeResendTransport([], $history);
    app()->instance('env', 'production');

    $this->artisan('jfitness:email-test', ['template' => 'all', '--to' => 'owner@example.test'])->assertFailed();
    expect($history)->toBeEmpty();
});

it('inspects published variable types and includes a trusted dashboard URL only when required', function () {
    $verification = ['status' => 'published', 'variables' => [
        ['key' => 'MEMBER_NAME', 'type' => 'string'],
        ['key' => 'OTP_CODE', 'type' => 'string'],
        ['key' => 'EXPIRY_MINUTES', 'type' => 'number'],
    ]];
    $welcome = ['status' => 'published', 'variables' => [
        ['key' => 'MEMBER_NAME', 'type' => 'string'],
        ['key' => 'MEMBER_NUMBER', 'type' => 'string'],
        ['key' => 'DASHBOARD_URL', 'type' => 'string', 'fallback_value' => null],
    ]];
    $history = [];
    fakeResendTransport([resendJson($verification), resendJson($welcome), resendJson($welcome), acceptedResendEmail()], $history);

    $this->artisan('jfitness:email-test', ['template' => 'all', '--check' => true])
        ->expectsOutputToContain('verification: published template and variable types verified.')
        ->expectsOutputToContain('DASHBOARD_URL is required')
        ->assertFailed();

    config(['services.resend.welcome_requires_dashboard_url' => true, 'app.url' => 'https://members.example.test']);
    $this->artisan('jfitness:email-test', ['template' => 'welcome', '--check' => true])->assertSuccessful();
    $mail = app(ResendTemplateMail::class);
    expect($mail->welcome('owner@example.test', 'Synthetic Member', 'JF-TEST')['id'])->not->toBeNull();

    expect($history[0]['request']->getMethod())->toBe('GET')
        ->and($history[0]['request']->getUri()->getPath())->toBe('/templates/verification-test')
        ->and($history[1]['request']->getUri()->getPath())->toBe('/templates/welcome-test')
        ->and(resendEnvelope($history, 3)['template']['variables']['DASHBOARD_URL'])->toBe('https://members.example.test/member/dashboard');

    config(['app.url' => 'http://members.example.test']);
    expect($mail->welcome('owner@example.test', 'Synthetic Member', 'JF-TEST')['error'])
        ->toBe('A trusted APP_URL is required for DASHBOARD_URL.')
        ->and($history)->toHaveCount(4);
});

it('reports an incompatible OTP type and a restricted metadata key safely', function () {
    $history = [];
    fakeResendTransport([
        resendJson(['status' => 'published', 'variables' => [
            ['key' => 'MEMBER_NAME', 'type' => 'string'],
            ['key' => 'OTP_CODE', 'type' => 'number'],
            ['key' => 'EXPIRY_MINUTES', 'type' => 'number'],
        ]]),
        resendJson(['name' => 'restricted_api_key', 'message' => 'Provider detail', 'statusCode' => 401], 401),
    ], $history);
    $this->artisan('jfitness:email-test', ['template' => 'all', '--check' => true])
        ->expectsOutputToContain('MEMBER_NAME, OTP_CODE, EXPIRY_MINUTES')
        ->expectsOutputToContain('Resend denied this operation for the configured key.')
        ->doesntExpectOutputToContain('Provider detail')->assertFailed();
    expect($history)->toHaveCount(2);
});

it('reports a missing dashboard variable without printing provider response details', function () {
    $history = [];
    fakeResendTransport([resendJson([
        'name' => 'validation_error', 'message' => 'Missing variable DASHBOARD_URL. Synthetic provider details.', 'statusCode' => 422,
    ], 422)], $history);

    $this->artisan('jfitness:email-test', ['template' => 'welcome', '--to' => 'owner@example.test'])
        ->expectsOutputToContain('Resend requires DASHBOARD_URL for the welcome template.')
        ->doesntExpectOutputToContain('Synthetic provider details')->assertFailed();
    expect($history)->toHaveCount(1);
});

it('reports API failure with redacted logs and preserves the OTP resend cooldown', function () {
    $history = [];
    fakeResendTransport([resendJson([
        'name' => 'validation_error', 'message' => 'Synthetic secret from the provider', 'statusCode' => 403,
    ], 403)], $history);
    Log::spy();

    $user = User::factory()->unverified()->create();
    $this->actingAs($user)->post(route('verification.send'))->assertSessionHasErrors('resend');
    $this->post(route('verification.send'))->assertSessionHasErrors('resend');
    expect($history)->toHaveCount(1);
    Log::shouldHaveReceived('warning')->once()->with('Resend template email failed.', [
        'template' => 'verification', 'reason' => 'Resend rejected the request. Check the published template, sender and recipient.',
    ]);
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('sends welcome after successful in-app verification and ignores repeated submissions', function () {
    $history = [];
    fakeResendTransport([acceptedResendEmail(), acceptedResendEmail()], $history);
    $this->post(route('register.store'), [
        'name' => 'Synthetic Member', 'email' => 'new-resend-member@example.test', 'password' => 'synthetic-password',
        'password_confirmation' => 'synthetic-password',
    ])->assertRedirect();

    $user = User::query()->where('email', 'new-resend-member@example.test')->sole();
    expect($history)->toHaveCount(1);
    $verification = resendEnvelope($history, 0)['template']['variables'];
    $this->get(route('member.dashboard'))->assertRedirect(route('verification.notice'));
    $this->get(route('verification.notice'))->assertOk()->assertDontSee($verification['OTP_CODE']);
    $this->post(route('verification.verify'), ['code' => $verification['OTP_CODE']])->assertRedirect(route('member.dashboard'));
    $this->post(route('verification.verify'), ['code' => $verification['OTP_CODE']])->assertRedirect(route('member.dashboard'));
    $this->get(route('member.dashboard'))->assertOk();

    $this->assertDatabaseMissing('contact_verifications', ['user_id' => $user->id]);
    expect($history)->toHaveCount(2)
        ->and($history[1]['request']->getHeaderLine('Idempotency-Key'))->not->toBeEmpty()
        ->and(resendEnvelope($history, 1)['template'])->toBe([
            'id' => 'welcome-test', 'variables' => ['MEMBER_NAME' => $user->name, 'MEMBER_NUMBER' => $user->member->number],
        ]);
});

it('shares the existing OTP deadline with the template and sends no welcome at expiry', function () {
    $history = [];
    fakeResendTransport([acceptedResendEmail()], $history);
    $user = User::factory()->unverified()->create();
    $this->actingAs($user)->post(route('verification.send'))->assertSessionHasNoErrors();
    $variables = resendEnvelope($history, 0)['template']['variables'];
    expect($variables['EXPIRY_MINUTES'])->toBe(ContactVerification::EXPIRY_MINUTES);
    $this->travel($variables['EXPIRY_MINUTES'])->minutes();
    $this->post(route('verification.verify'), ['code' => $variables['OTP_CODE']])->assertSessionHasErrors('code');
    expect($history)->toHaveCount(1)->and($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('suppresses the welcome email if the verification transaction rolls back', function () {
    $history = [];
    fakeResendTransport([acceptedResendEmail()], $history);
    $user = User::factory()->unverified()->create();
    $verification = app(ContactVerification::class);
    expect($verification->send($user))->toBeTrue();
    $code = resendEnvelope($history, 0)['template']['variables']['OTP_CODE'];

    expect(fn () => DB::transaction(function () use ($verification, $user, $code, &$history) {
        expect($verification->verify($user, $code))->toBeTrue()->and($history)->toHaveCount(1);
        throw new RuntimeException('Synthetic rollback');
    }))->toThrow(RuntimeException::class, 'Synthetic rollback');

    expect($history)->toHaveCount(1)->and($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('keeps the member verified if the welcome delivery fails', function () {
    $history = [];
    fakeResendTransport([acceptedResendEmail(), resendJson([
        'name' => 'rate_limit_exceeded', 'message' => 'Synthetic API failure', 'statusCode' => 429,
    ], 429)], $history);
    $user = User::factory()->unverified()->create();
    $this->actingAs($user)->post(route('verification.send'))->assertSessionHasNoErrors();
    $code = resendEnvelope($history, 0)['template']['variables']['OTP_CODE'];
    $this->post(route('verification.verify'), ['code' => $code])->assertRedirect(route('member.dashboard'));
    $this->post(route('verification.verify'), ['code' => $code])->assertRedirect(route('member.dashboard'));
    expect($history)->toHaveCount(2)->and($user->fresh()->hasVerifiedEmail())->toBeTrue();
});
