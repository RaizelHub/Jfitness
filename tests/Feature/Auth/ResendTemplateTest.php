<?php

use App\Enums\EmailTemplate;
use App\Events\PaymentReviewed;
use App\Jobs\SendTransactionalEmail;
use App\Models\CoachProfile;
use App\Models\EmailDelivery;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\PrepaidPackage;
use App\Models\ScheduledSession;
use App\Models\ServiceOffering;
use App\Models\TrainingService;
use App\Models\User;
use App\Services\ConfirmPayment;
use App\Services\ContactVerification;
use App\Services\EmailVariables;
use App\Services\RecordPayment;
use App\Services\RequestOffering;
use App\Services\ResendTemplateMail;
use App\Services\TrainingBookings;
use App\Services\TransactionalEmails;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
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
    return resendJson(['id' => (string) Str::uuid()]);
}

function resendEnvelope(array $history, int $index): array
{
    return json_decode((string) $history[$index]['request']->getBody(), true, flags: JSON_THROW_ON_ERROR);
}

it('sends synthetic authentication templates to one explicit recipient without creating accounts', function () {
    $history = [];
    fakeResendTransport([acceptedResendEmail(), acceptedResendEmail()], $history);

    $this->artisan('jfitness:email-test', ['template' => 'verification', '--to' => 'owner@example.test'])
        ->expectsOutputToContain('verification: Resend accepted the request. Email ID')
        ->assertSuccessful();
    $this->artisan('jfitness:email-test', ['template' => 'welcome', '--to' => 'owner@example.test'])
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

    $this->artisan('jfitness:email-test', ['template' => 'verification', '--check' => true])
        ->expectsOutputToContain('verification: published template and variable types verified.')
        ->assertSuccessful();
    $this->artisan('jfitness:email-test', ['template' => 'welcome', '--check' => true])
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
    $this->artisan('jfitness:email-test', ['template' => 'verification', '--check' => true])
        ->expectsOutputToContain('MEMBER_NAME, OTP_CODE, EXPIRY_MINUTES')
        ->assertFailed();
    $this->artisan('jfitness:email-test', ['template' => 'welcome', '--check' => true])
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
    expect($history)->toHaveCount(1);
    $delivery = EmailDelivery::query()->where('template', EmailTemplate::Welcome->value)->sole();
    (new SendTransactionalEmail($delivery->id))->handle(app(ResendTemplateMail::class), app(EmailVariables::class));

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
    $delivery = EmailDelivery::query()->where('template', EmailTemplate::Welcome->value)->sole();
    expect(fn () => (new SendTransactionalEmail($delivery->id))->handle(app(ResendTemplateMail::class), app(EmailVariables::class)))
        ->toThrow(RuntimeException::class, 'Temporary transactional email failure.');
    expect($history)->toHaveCount(2)->and($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

function runResendJob(EmailTemplate $template, ?int $source = null): EmailDelivery
{
    $delivery = EmailDelivery::query()->where('template', $template->value)
        ->when($source !== null, fn ($query) => $query->where('source_id', $source))->sole();
    (new SendTransactionalEmail($delivery->id))->handle(app(ResendTemplateMail::class), app(EmailVariables::class));

    return $delivery->refresh();
}

function resendPayment(User $member, User $admin, ServiceOffering $offering, string $purpose = 'purchase'): Payment
{
    config(['payments.fulfillment.mode' => 'synthetic', 'payments.fulfillment.business_cutoff' => '04:00']);
    $cash = PaymentMethod::firstOrCreate(['channel' => 'cash'], ['name' => 'Synthetic cash', 'active' => true]);
    $purchase = app(RequestOffering::class)->submit($member->member, $offering, 'base', $offering->base_price_cents, $purpose);

    return app(RecordPayment::class)->submit($purchase, $cash, $admin);
}

function resendOffering(string $type = 'membership'): ServiceOffering
{
    return ServiceOffering::create([
        'name' => 'Synthetic <strength>', 'type' => $type, 'base_price_cents' => 123456,
        'duration' => 7, 'duration_unit' => 'days', 'entry_privileges' => 'Synthetic terms', 'published' => true,
    ]);
}

it('validates and sends all twelve synthetic payloads only with explicit bulk confirmation', function () {
    foreach (EmailTemplate::cases() as $template) {
        config(['services.resend.templates.'.$template->configKey() => 'mock-'.$template->value]);
    }
    // Dashboard URLs can be retained in local configuration.
    config(['services.resend.templates.digital_receipt' => 'https://resend.com/templates/00000000-0000-4000-8000-000000000015']);
    $history = [];
    fakeResendTransport(array_map(fn () => acceptedResendEmail(), EmailTemplate::cases()), $history);
    $this->artisan('jfitness:email-test', ['template' => 'all', '--dry-run' => true])->assertSuccessful();
    $this->artisan('jfitness:email-test', ['template' => 'all', '--to' => 'owner@example.test'])->assertExitCode(2);
    expect($history)->toBeEmpty();
    $this->artisan('jfitness:email-test', ['template' => 'all', '--to' => 'owner@example.test', '--confirm-all' => true])->assertSuccessful();

    $keys = [
        'verification' => 'OTP_CODE EXPIRY_MINUTES',
        'welcome' => 'MEMBER_NUMBER',
        'password-reset' => 'RESET_URL EXPIRY_MINUTES',
        'payment-confirmed' => 'AMOUNT_PAID RECEIPT_NUMBER MEMBER_NUMBER SERVICE_NAME PAYMENT_METHOD CONFIRMED_AT',
        'payment-rejected' => 'AMOUNT_SUBMITTED TRANSACTION_REFERENCE SERVICE_NAME PAYMENT_METHOD REJECTED_AT REJECTION_REASON',
        'membership-activated' => 'MEMBER_NUMBER MEMBERSHIP_PLAN START_DATE END_DATE',
        'membership-expiring' => 'MEMBER_NUMBER MEMBERSHIP_PLAN DAYS_REMAINING EXPIRATION_DATE',
        'membership-expired' => 'MEMBER_NUMBER MEMBERSHIP_PLAN EXPIRATION_DATE',
        'booking-confirmed' => 'SESSION_NAME SESSION_MONTH SESSION_DAY SESSION_DATE SESSION_TIME BOOKING_REFERENCE',
        'booking-cancelled' => 'SESSION_NAME SESSION_MONTH SESSION_DAY SESSION_DATE SESSION_TIME BOOKING_REFERENCE CANCELLATION_REASON',
        'session-reminder' => 'REMINDER_LABEL SESSION_NAME SESSION_MONTH SESSION_DAY SESSION_DATE SESSION_TIME BOOKING_REFERENCE',
        'digital-receipt' => 'MEMBER_NUMBER RECEIPT_NUMBER TRANSACTION_REFERENCE PAYMENT_METHOD ISSUED_AT SERVICE_NAME SUBTOTAL DISCOUNT_AMOUNT AMOUNT_PAID',
    ];
    foreach (EmailTemplate::cases() as $index => $template) {
        $payload = resendEnvelope($history, $index)['template'];
        expect($payload['id'])->toBe($template === EmailTemplate::DigitalReceipt
            ? '00000000-0000-4000-8000-000000000015' : 'mock-'.$template->value);
        $actual = $payload['variables'];
        $expected = explode(' ', 'MEMBER_NAME '.$keys[$template->value]);
        sort($expected);
        $actualKeys = array_keys($actual);
        sort($actualKeys);
        expect($actualKeys)->toBe($expected);
        foreach ($actual as $key => $value) {
            expect(gettype($value))->toBe(in_array($key, ['EXPIRY_MINUTES', 'DAYS_REMAINING'], true) ? 'integer' : 'string');
        }
    }

    expect($history)->toHaveCount(12);
    $this->assertDatabaseCount('email_deliveries', 0);
    $this->assertDatabaseCount('users', 0);
});

it('uses a persisted receipt, queues immediate membership activation and deduplicates payment acknowledgment', function () {
    config([
        'services.resend.templates.digital_receipt' => 'receipt-test',
        'services.resend.templates.payment_confirmed' => 'confirmation-test',
        'services.resend.templates.membership_activated' => 'activated-test',
    ]);
    $history = [];
    fakeResendTransport([acceptedResendEmail(), acceptedResendEmail(), acceptedResendEmail()], $history);
    $member = User::factory()->create(['name' => 'Synthetic <member>']);
    $admin = User::factory()->admin()->create();
    $payment = resendPayment($member, $admin, resendOffering());
    $receipt = app(ConfirmPayment::class)->confirm($payment, $admin);
    expect($history)->toBeEmpty();
    $this->assertDatabaseCount('email_deliveries', 2);
    $this->assertDatabaseCount('jobs', 2);

    config(['services.resend.payment_notice' => 'payment-confirmed']);
    event(new PaymentReviewed($payment->id));
    $this->assertDatabaseCount('email_deliveries', 2);
    expect(runResendJob(EmailTemplate::DigitalReceipt, $payment->id)->status)->toBe('accepted');
    runResendJob(EmailTemplate::MembershipActivated);
    $variables = resendEnvelope($history, 0)['template']['variables'];
    expect($variables['MEMBER_NAME'])->toBe('Synthetic &lt;member&gt;')
        ->and($variables['SERVICE_NAME'])->toBe('Synthetic &lt;strength&gt;')
        ->and($variables['RECEIPT_NUMBER'])->toBe($receipt->number)
        ->and($variables['SUBTOTAL'])->toBe('₱1,234.56')
        ->and($variables['DISCOUNT_AMOUNT'])->toBe('₱0.00')
        ->and($variables['AMOUNT_PAID'])->toBe('₱1,234.56')
        ->and($variables['TRANSACTION_REFERENCE'])->toBe('')
        ->and($variables['ISSUED_AT'])->toEndWith('Manila time');

    $second = resendPayment($member, $admin, resendOffering('day_pass'));
    $receipt = app(ConfirmPayment::class)->confirm($second, $admin);
    runResendJob(EmailTemplate::PaymentConfirmed, $second->id);
    expect(resendEnvelope($history, 2)['template']['variables']['RECEIPT_NUMBER'])->toBe($receipt->number);
});

it('preserves payment rollback and rejection authorization and escapes the persisted rejection reason', function () {
    config(['services.resend.templates.payment_rejected' => 'rejected-test']);
    $history = [];
    fakeResendTransport([acceptedResendEmail()], $history);
    $member = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $payment = resendPayment($member, $admin, resendOffering());
    $request = ['reason' => 'Receipt <needs review>'];
    $this->actingAs($member)->post(route('admin.payments.reject', $payment), $request)->assertForbidden();
    expect(fn () => DB::transaction(function () use ($payment, $admin, $request) {
        app(ConfirmPayment::class)->reject($payment, $admin, $request['reason']);
        throw new RuntimeException('Synthetic rollback');
    }))->toThrow(RuntimeException::class, 'Synthetic rollback');
    $this->assertDatabaseCount('email_deliveries', 0);
    expect($payment->fresh()->status)->toBe('pending');
    $this->actingAs($admin)->post(route('admin.payments.reject', $payment), $request)->assertRedirect();
    runResendJob(EmailTemplate::PaymentRejected, $payment->id);
    expect(resendEnvelope($history, 0)['template']['variables']['REJECTION_REASON'])->toBe('Receipt &lt;needs review&gt;');
    $this->assertDatabaseCount('receipts', 0);
    $this->assertDatabaseCount('membership_terms', 0);
});

it('keeps a confirmed payment, receipt and membership intact when the queued receipt is rejected', function () {
    config(['services.resend.templates.digital_receipt' => 'receipt-test']);
    $history = [];
    fakeResendTransport([resendJson([
        'name' => 'validation_error', 'message' => 'Synthetic failure', 'statusCode' => 422,
    ], 422)], $history);
    $member = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $payment = resendPayment($member, $admin, resendOffering());
    $receipt = app(ConfirmPayment::class)->confirm($payment, $admin);
    expect(runResendJob(EmailTemplate::DigitalReceipt, $payment->id)->status)->toBe('failed');
    expect($payment->fresh()->status)->toBe('confirmed')
        ->and($payment->purchase()->sole()->status)->toBe('paid')
        ->and($receipt->fresh()->amount_cents)->toBe($payment->amount_cents)
        ->and($member->member->terms()->count())->toBe(1);
});

it('defers future membership activation and suppresses expiration where renewed coverage is continuous', function () {
    $this->freezeSecond();
    config([
        'services.resend.templates.membership_activated' => 'activated-test',
        'services.resend.templates.membership_expiring' => 'expiring-test',
        'services.resend.templates.membership_expired' => 'expired-test',
    ]);
    $history = [];
    fakeResendTransport([acceptedResendEmail(), acceptedResendEmail(), acceptedResendEmail()], $history);
    $admin = User::factory()->admin()->create();
    $member = User::factory()->create();
    $single = User::factory()->create();
    $offer = resendOffering();
    $settler = app(ConfirmPayment::class);
    $settler->confirm(resendPayment($member, $admin, $offer), $admin);
    $settler->confirm(resendPayment($member, $admin, $offer, 'renewal'), $admin);
    $settler->confirm(resendPayment($single, $admin, $offer), $admin);
    [$first, $renewal] = $member->member->terms()->orderBy('starts_at')->get()->all();
    $alone = $single->member->terms()->sole();
    $emails = app(TransactionalEmails::class);

    $this->assertDatabaseMissing('email_deliveries', ['source_id' => $renewal->id, 'template' => EmailTemplate::MembershipActivated->value]);
    $this->travelTo($first->expires_at->subDays(2));
    $emails->membershipExpiring($first, 2);
    $emails->membershipExpiring($alone, 2);
    $this->assertDatabaseMissing('email_deliveries', ['source_id' => $first->id, 'template' => EmailTemplate::MembershipExpiring->value]);
    runResendJob(EmailTemplate::MembershipExpiring, $alone->id);
    expect(resendEnvelope($history, 0)['template']['variables']['DAYS_REMAINING'])->toBe(2);

    $this->travelTo($first->expires_at);
    $emails->membershipExpired($first);
    $emails->membershipExpired($alone);
    $emails->membershipActivated($renewal);
    $this->assertDatabaseMissing('email_deliveries', ['source_id' => $first->id, 'template' => EmailTemplate::MembershipExpired->value]);
    runResendJob(EmailTemplate::MembershipExpired, $alone->id);
    runResendJob(EmailTemplate::MembershipActivated, $renewal->id);
    expect($single->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('queues actual booking, reminder and cancellation data without coach names or credit deductions', function () {
    config([
        'training.mode' => 'synthetic', 'training.validity_rule' => 'confirmation_to_expiry_by_session_start', 'training.cancellation_minutes' => 30,
        'services.resend.templates.booking_confirmed' => 'booking-test', 'services.resend.templates.booking_cancelled' => 'cancel-test',
        'services.resend.templates.session_reminder' => 'reminder-test',
    ]);
    $history = [];
    fakeResendTransport([acceptedResendEmail(), acceptedResendEmail(), acceptedResendEmail()], $history);
    $member = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $service = TrainingService::create(['name' => 'Synthetic strength', 'kind' => 'group', 'active' => true]);
    $coach = CoachProfile::create(['name' => 'Private fixture coach', 'active' => true,
        'availability' => array_map(fn ($day) => ['day' => $day, 'opens' => '00:00', 'closes' => '24:00'], range(1, 7))]);
    $coach->services()->attach($service);
    $package = PrepaidPackage::create(['service_offering_id' => resendOffering('training_package')->id, 'credits' => 2]);
    $package->services()->attach($service);
    app(ConfirmPayment::class)->confirm(resendPayment($member, $admin, $package->offering), $admin);
    $starts = now()->addHours(3);
    $session = ScheduledSession::create(['coach_profile_id' => $coach->id, 'training_service_id' => $service->id,
        'title' => 'Synthetic <session>', 'starts_at' => $starts, 'ends_at' => $starts->addHour(), 'capacity' => 2,
        'fee_cents' => 10000, 'venue' => 'Synthetic room', 'open' => true]);
    $engine = app(TrainingBookings::class);
    $booking = $engine->reserve($member, $member->member, $session);
    runResendJob(EmailTemplate::BookingConfirmed, $booking->id);
    $emails = app(TransactionalEmails::class);
    $emails->sessionReminder($booking, 'Synthetic lead time', 'approved-window');
    $emails->sessionReminder($booking, 'Synthetic lead time', 'approved-window');
    runResendJob(EmailTemplate::SessionReminder, $booking->id);
    $engine->cancel($member, $booking);
    runResendJob(EmailTemplate::BookingCancelled, $booking->id);

    foreach ($history as $index => $message) {
        $variables = resendEnvelope($history, $index)['template']['variables'];
        expect($variables)->not->toHaveKey('COACH_NAME')
            ->and($variables['SESSION_NAME'])->toBe('Synthetic &lt;session&gt;')
            ->and($variables['BOOKING_REFERENCE'])->toBe((string) $booking->id);
    }
    expect(resendEnvelope($history, 1)['template']['variables']['REMINDER_LABEL'])->toBe('Synthetic lead time')
        ->and(resendEnvelope($history, 2)['template']['variables']['CANCELLATION_REASON'])->toBe('')
        ->and($booking->package->credits_remaining)->toBe(2);
    $this->assertDatabaseCount('session_deductions', 0);
});

it('stores only a delivery identifier in the reset queue and uses a trusted single-use broker URL', function () {
    config([
        'services.resend.templates.password_reset' => 'reset-test',
        'services.resend.password_reset_untracked' => true, 'services.resend.password_reset_from' => 'auth@example.test',
        'app.url' => 'https://member.example.test',
    ]);
    $user = User::factory()->create(['email' => 'synthetic-reset@example.test']);
    $history = [];
    fakeResendTransport([acceptedResendEmail()], $history);

    $this->postJson(route('password.email'), ['email' => 'missing-user@example.test'])->assertOk()
        ->assertJsonPath('message', 'If an account matches that address, password reset instructions will be sent.');
    $this->postJson(route('password.email'), ['email' => $user->email])->assertOk()
        ->assertJsonPath('message', 'If an account matches that address, password reset instructions will be sent.');
    $delivery = EmailDelivery::query()->sole();
    $token = $delivery->reset_token;
    $job = DB::table('jobs')->where('queue', 'email-auth')->sole();
    expect($token)->toBeString()->not->toBeEmpty();
    expect($job->payload)->not->toContain($token)->not->toContain($user->email);
    expect(DB::table('email_deliveries')->where('id', $delivery->id)->value('reset_token'))->not->toContain($token);
    expect($history)->toBeEmpty();

    runResendJob(EmailTemplate::PasswordReset);
    $payload = resendEnvelope($history, 0);
    expect($payload['from'])->toContain('auth@example.test')
        ->and($payload['template']['variables']['RESET_URL'])->toStartWith('https://member.example.test/reset-password/')
        ->and($payload['template']['variables']['EXPIRY_MINUTES'])->toBe(60)
        ->and($delivery->refresh()->reset_token)->toBeNull();
    $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertHeader('Referrer-Policy', 'no-referrer');
    $reset = ['token' => $token, 'email' => $user->email, 'password' => 'synthetic-password', 'password_confirmation' => 'synthetic-password'];
    $this->post(route('password.update'), $reset)->assertSessionHasNoErrors()->assertRedirect(route('login'));
    $this->post(route('password.update'), $reset)->assertSessionHasErrors('email');
});

it('rate limits password recovery and blocks reset email without HTTPS and untracked sending', function () {
    $history = [];
    fakeResendTransport([], $history);
    $user = User::factory()->create();
    config(['app.url' => 'http://localhost:8000', 'services.resend.password_reset_untracked' => false]);
    for ($i = 0; $i < 6; $i++) {
        $this->postJson(route('password.email'), ['email' => $user->email])->assertOk();
    }
    $this->postJson(route('password.email'), ['email' => $user->email])->assertTooManyRequests();
    $this->assertDatabaseCount('email_deliveries', 0);
    expect($history)->toBeEmpty();
});

it('retries transient email failures with the same idempotency key and ignores duplicate jobs', function () {
    $user = User::factory()->create();
    $history = [];
    fakeResendTransport([resendJson(['name' => 'rate_limit_exceeded', 'message' => 'Synthetic failure', 'statusCode' => 429], 429), acceptedResendEmail()], $history);
    app(TransactionalEmails::class)->enqueue(EmailTemplate::Welcome, $user);
    $delivery = EmailDelivery::query()->sole();
    $job = new SendTransactionalEmail($delivery->id);
    expect($job->backoff())->toBe([15, 60, 240]);
    expect(fn () => $job->handle(app(ResendTemplateMail::class), app(EmailVariables::class)))->toThrow(RuntimeException::class, 'Temporary transactional email failure.');
    expect($delivery->refresh()->status)->toBe('queued')->and($delivery->attempts)->toBe(1);
    runResendJob(EmailTemplate::Welcome);
    runResendJob(EmailTemplate::Welcome);
    expect($history)->toHaveCount(2)
        ->and($history[0]['request']->getHeaderLine('Idempotency-Key'))->toBe($delivery->event_key)
        ->and($history[1]['request']->getHeaderLine('Idempotency-Key'))->toBe($delivery->event_key)
        ->and($delivery->refresh()->status)->toBe('accepted');
});

it('refuses to generate a code on a logging verification transport', function () {
    config(['contact.verification_mailer' => 'log']);
    $user = User::factory()->unverified()->create();
    $this->actingAs($user)->post(route('verification.send'))->assertSessionHasErrors('resend');
    $this->assertDatabaseCount('contact_verifications', 0);
    $this->assertDatabaseCount('email_deliveries', 0);
});

it('consumes the database queue job and records provider acceptance via the Laravel worker', function () {
    $history = [];
    fakeResendTransport([acceptedResendEmail()], $history);
    app(TransactionalEmails::class)->enqueue(EmailTemplate::Welcome, User::factory()->create());
    $this->assertDatabaseCount('jobs', 1);
    $exit = Artisan::call('queue:work', [
        'connection' => 'database', '--queue' => 'email', '--once' => true, '--sleep' => 0,
    ]);
    expect($exit)->toBe(0)->and($history)->toHaveCount(1);
    $this->assertDatabaseCount('jobs', 0);
    $this->assertDatabaseHas('email_deliveries', ['status' => 'accepted', 'delivered_at' => null]);
});

it('accepts only signed Resend delivery webhooks and handles out-of-order events', function () {
    $user = User::factory()->create();
    app(TransactionalEmails::class)->enqueue(EmailTemplate::Welcome, $user);
    $delivery = EmailDelivery::query()->sole();
    $secret = random_bytes(32);
    config(['services.resend.webhook_secret' => 'whsec_'.base64_encode($secret)]);
    $id = (string) Str::uuid();
    $webhook = function (string $type, bool $valid = true) use ($delivery, $id, $secret) {
        $body = json_encode(['type' => $type, 'data' => ['email_id' => $id, 'tags' => ['jfitness_event' => $delivery->event_key]]], JSON_THROW_ON_ERROR);
        $at = time();
        $signature = base64_encode(hash_hmac('sha256', 'mock-message.'.$at.'.'.$body, $secret, true));

        return $this->call('POST', '/webhooks/resend', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_SVIX_ID' => 'mock-message', 'HTTP_SVIX_TIMESTAMP' => (string) $at,
            'HTTP_SVIX_SIGNATURE' => 'v1,'.($valid ? $signature : base64_encode('invalid')),
        ], $body);
    };

    $webhook('email.delivered', false)->assertBadRequest();
    expect($delivery->refresh()->status)->toBe('queued');
    $webhook('email.failed')->assertNoContent();
    expect($delivery->refresh()->status)->toBe('failed');
    $webhook('email.delivered')->assertNoContent();
    $webhook('email.bounced')->assertNoContent();
    expect($delivery->refresh()->status)->toBe('delivered')->and($delivery->provider_id)->toBe($id);
});
