<?php

use App\Http\Middleware\MobileMember;
use App\Jobs\SendMobileVerification;
use App\Models\CoachProfile;
use App\Models\MemberQrIdentifier;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\PrepaidPackage;
use App\Models\Receipt;
use App\Models\ScheduledSession;
use App\Models\ServiceOffering;
use App\Models\TrainingService;
use App\Models\User;
use App\Notifications\ContactVerificationCode;
use App\Services\ConfirmPayment;
use App\Services\ContactVerification;
use App\Services\MemberQrCards;
use App\Services\RecordPayment;
use App\Services\RequestOffering;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function mobileHeaders(?string $token = null): array
{
    Auth::forgetGuards();
    Auth::shouldUse('web');

    return $token === null ? [] : ['Authorization' => 'Bearer '.$token];
}

function mobileMemberToken(User $user): string
{
    return $user->createToken('Synthetic Android', [MobileMember::ACCESS], now()->addDay())->plainTextToken;
}

function mobileCredentials(User $user): array
{
    return ['email' => $user->email, 'password' => 'password', 'device_name' => 'Synthetic Android'];
}

it('registers a member without exposing account existence or issuing a token', function () {
    Queue::fake([SendMobileVerification::class]);
    Notification::fake();
    $input = [
        'name' => 'Synthetic Member',
        'email' => 'MOBILE@example.test',
        'password' => 'sample-password',
        'password_confirmation' => 'sample-password',
        'role' => 'admin',
    ];
    $first = $this->postJson('/api/v1/auth/register', $input)->assertAccepted()->assertJsonMissingPath('data.token');
    $this->postJson('/api/v1/auth/register', $input)->assertAccepted()->assertExactJson($first->json());
    $user = User::query()->where('email', 'mobile@example.test')->sole();
    expect($user->role->value)->toBe('member')->and($user->member)->not->toBeNull();
    Queue::assertPushed(SendMobileVerification::class, 1);
    Queue::assertPushed(SendMobileVerification::class, fn ($job) => $job->userId === $user->id && $job->queue === 'email-auth');
    $this->assertDatabaseCount('personal_access_tokens', 0);

    (new SendMobileVerification($user->id))->handle(app(ContactVerification::class));
    Notification::assertSentOnDemandTimes(ContactVerificationCode::class, 1);
});

it('exchanges proven password credentials for an OTP-only token and consumes the OTP once', function () {
    Notification::fake();
    Event::fake([Verified::class]);
    $user = User::factory()->unverified()->create();
    $this->freezeTime();
    $partial = $this->postJson('/api/v1/auth/login', mobileCredentials($user), mobileHeaders())
        ->assertOk()->assertJsonPath('data.verification_required', true)
        ->assertJsonPath('data.expires_at', now()->addMinutes(10)->toISOString())->json('data.token');
    $this->getJson('/api/v1/profile', mobileHeaders($partial))->assertForbidden()->assertJsonPath('code', 'verification_required');
    $this->getJson('/api/v1/qr-card/image', mobileHeaders($partial))->assertForbidden();
    $this->postJson('/api/v1/auth/resend-otp', [], mobileHeaders($partial))->assertAccepted();
    $this->postJson('/api/v1/auth/resend-otp', [], mobileHeaders($partial))->assertTooManyRequests()->assertHeader('Retry-After', '60');

    $code = '';
    Notification::assertSentOnDemand(ContactVerificationCode::class, function ($delivery) use (&$code): bool {
        $code = $delivery->code;

        return true;
    });
    $this->postJson('/api/v1/auth/verify-email', ['code' => (int) $code], mobileHeaders($partial))
        ->assertUnprocessable()->assertJsonPath('code', 'validation_failed')->assertJsonValidationErrors('code');
    $this->postJson('/api/v1/auth/verify-email', ['code' => $code], mobileHeaders($partial))
        ->assertOk()->assertJsonMissingPath('data.token');
    $this->postJson('/api/v1/auth/verify-email', ['code' => $code], mobileHeaders($partial))->assertUnauthorized();
    $this->assertDatabaseMissing('contact_verifications', ['user_id' => $user->id]);
    Event::assertDispatchedTimes(Verified::class, 1);

    $full = $this->postJson('/api/v1/auth/login', mobileCredentials($user), mobileHeaders())
        ->assertOk()->assertJsonPath('data.verification_required', false)
        ->assertJsonPath('data.expires_at', now()->addDays(30)->toISOString())->json('data.token');
    $this->getJson('/api/v1/auth/me', mobileHeaders($full))->assertOk()->assertJsonPath('data.email_verified', true)
        ->assertJsonPath('data.number', $user->member->number)->assertJsonMissingPath('data.password')->assertJsonMissingPath('data.role');
    $this->postJson('/api/v1/auth/logout', [], mobileHeaders($full))->assertNoContent();
    $this->getJson('/api/v1/auth/me', mobileHeaders($full))->assertUnauthorized();
});

function mobileOffering(array $attributes = []): ServiceOffering
{
    return ServiceOffering::create([
        'name' => 'Synthetic membership', 'type' => 'membership', 'base_price_cents' => 50000,
        'duration' => 1, 'duration_unit' => 'months', 'published' => true, 'entry_privileges' => 'Synthetic entry',
        ...$attributes,
    ]);
}

it('preserves official display rates and uses server quotes and review for purchases and renewals', function () {
    config(['payments.fulfillment.mode' => 'synthetic', 'payments.fulfillment.business_cutoff' => '04:00']);
    Storage::fake('payment_evidence');
    $member = User::factory()->create();
    $other = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $token = mobileMemberToken($member);
    $otherToken = mobileMemberToken($other);
    $offering = mobileOffering();
    $unpublished = mobileOffering(['name' => 'Private unpublished plan', 'published' => false]);
    $digital = PaymentMethod::create(['channel' => 'gcash', 'name' => 'Synthetic GCash', 'active' => true, 'requires_reference' => true, 'requires_evidence' => true, 'unique_reference' => true]);
    PaymentMethod::create(['channel' => 'cash', 'name' => 'Synthetic cash', 'active' => true]);

    $this->getJson('/api/v1/dashboard', mobileHeaders())->assertUnauthorized();
    $this->getJson('/api/v1/dashboard', mobileHeaders($token))->assertOk()->assertJsonPath('data.membership_status', 'none')
        ->assertJsonPath('data.current_membership', null)
        ->assertJsonPath('data.pending_request', null);
    $this->getJson('/api/v1/gym-rates', mobileHeaders($token))->assertOk()->assertJsonCount(6, 'data.advertised_rates')
        ->assertJsonPath('data.advertised_rates.2', ['name' => 'Non-Member, 1st and 2nd payment', 'amount_cents' => 60000]);
    $this->getJson('/api/v1/offerings?per_page=1', mobileHeaders($token))->assertOk()->assertJsonPath('meta.per_page', 1)
        ->assertJsonPath('data.0.id', $offering->id);
    $this->getJson('/api/v1/offerings?per_page=51', mobileHeaders($token))->assertUnprocessable()->assertJsonValidationErrors('per_page');
    $this->getJson('/api/v1/offerings/'.$unpublished->id, mobileHeaders($token))->assertNotFound();
    $this->getJson('/api/v1/offerings/'.$offering->id, mobileHeaders($token))->assertOk()->assertJsonPath('data.prices.base.price_cents', 50000);

    $purchasePath = '/api/v1/offerings/'.$offering->id.'/requests';
    $input = ['price_option' => 'base', 'expected_price_cents' => 50000, 'purpose' => 'purchase'];
    $this->postJson($purchasePath, [...$input, 'expected_price_cents' => 1], mobileHeaders($token))->assertUnprocessable()->assertJsonValidationErrors('price_option');
    $this->postJson($purchasePath, [...$input, 'purpose' => 'renewal'], mobileHeaders($token))->assertUnprocessable()->assertJsonValidationErrors('purpose');
    $purchase = $this->postJson($purchasePath, $input, mobileHeaders($token))->assertCreated()
        ->assertJsonPath('data.total_cents', 50000)->assertJsonPath('data.status', 'pending_payment')->json('data.id');
    $this->getJson('/api/v1/dashboard', mobileHeaders($token))->assertOk()
        ->assertJsonPath('data.current_membership', null)->assertJsonPath('data.pending_request.id', $purchase)
        ->assertJsonPath('data.latest_payment', null);
    $this->postJson($purchasePath, $input, mobileHeaders($token))->assertUnprocessable()->assertJsonValidationErrors('price_option');
    $this->getJson('/api/v1/membership/requests', mobileHeaders($otherToken))->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/payment-methods', mobileHeaders($token))->assertOk()->assertJsonPath('data.methods.0.id', $digital->id)->assertJsonCount(1, 'data.methods');

    $paymentPath = '/api/v1/purchases/'.$purchase.'/payments';
    $paymentForm = ['payment_method_id' => $digital->id, 'reference' => 'SYNTHETIC108'];
    $this->postJson($paymentPath, $paymentForm, mobileHeaders($otherToken))->assertForbidden();
    $this->post($paymentPath, [...$paymentForm, 'evidence' => UploadedFile::fake()->create('invalid.pdf', 1, 'application/pdf')],
        [...mobileHeaders($token), 'Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('evidence');
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aQL8AAAAASUVORK5CYII=');
    $payment = $this->post($paymentPath, [...$paymentForm, 'evidence' => UploadedFile::fake()->createWithContent('synthetic.png', $png)],
        [...mobileHeaders($token), 'Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.has_evidence', true)
        ->assertJsonMissingPath('data.evidence_path')->assertJsonPath('data.status', 'pending')->json('data.id');
    Storage::disk('payment_evidence')->assertExists(Payment::findOrFail($payment)->evidence_path);
    $this->post($paymentPath, [...$paymentForm, 'evidence' => UploadedFile::fake()->createWithContent('synthetic.png', $png)],
        [...mobileHeaders($token), 'Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('payment_method_id');
    expect(Storage::disk('payment_evidence')->allFiles())->toHaveCount(1);
    $this->getJson('/api/v1/payments/'.$payment, mobileHeaders($otherToken))->assertNotFound();
    $this->getJson('/api/v1/payments', mobileHeaders($token))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/dashboard', mobileHeaders($token))->assertOk()
        ->assertJsonPath('data.latest_payment.status', 'pending')->assertJsonMissingPath('data.latest_payment.evidence_path')
        ->assertJsonPath('data.pending_request.latest_payment_status', 'pending');
    $this->getJson('/api/v1/membership/requests', mobileHeaders($token))->assertOk()
        ->assertJsonPath('data.0.latest_payment_status', 'pending');
    $this->getJson('/api/v1/dashboard', mobileHeaders($otherToken))->assertOk()
        ->assertJsonPath('data.pending_request', null)->assertJsonPath('data.latest_payment', null);
    $this->getJson('/api/v1/receipts', mobileHeaders($token))->assertOk()->assertJsonCount(0, 'data');

    mobileHeaders();
    $this->actingAs($admin, 'web')->get(route('admin.payments.index'))->assertOk();
    $this->post(route('admin.payments.confirm', $payment), ['funds_verified' => '1'])->assertRedirect()->assertSessionHasNoErrors();
    $receipt = Receipt::query()->sole();
    $this->getJson('/api/v1/receipts/'.$receipt->id, mobileHeaders($otherToken))->assertNotFound();
    $this->getJson('/api/v1/receipts/'.$receipt->id, mobileHeaders($token))->assertOk()
        ->assertJsonPath('data.amount_cents', 50000)->assertJsonMissingPath('data.verifier')->assertJsonMissingPath('data.snapshot');
    $this->getJson('/api/v1/membership/history', mobileHeaders($token))->assertOk()->assertJsonPath('data.0.service_type', 'membership');
    $this->getJson('/api/v1/membership', mobileHeaders($token))->assertOk()->assertJsonPath('data.status', 'active');
    $term = $member->member->terms()->sole();
    $this->travelTo($term->expires_at->subHours(25));
    $token = mobileMemberToken($member);
    $this->getJson('/api/v1/dashboard', mobileHeaders($token))->assertOk()
        ->assertJsonPath('data.current_membership.status', 'active')->assertJsonPath('data.current_membership.remaining_days', 2);
    $this->travelTo($term->expires_at);
    $token = mobileMemberToken($member);
    $this->getJson('/api/v1/membership', mobileHeaders($token))->assertOk()
        ->assertJsonPath('data.status', 'expired')->assertJsonPath('data.current_membership.remaining_days', 0);
    $this->getJson('/api/v1/offerings/'.$offering->id, mobileHeaders($token))->assertOk()->assertJsonPath('data.can_renew', true);
    $this->postJson($purchasePath, [...$input, 'purpose' => 'renewal'], mobileHeaders($token))->assertCreated()->assertJsonPath('data.purpose', 'renewal');
});

it('serves only an authenticated scannable QR image without returning the identifier as data', function () {
    $member = User::factory()->create();
    $other = User::factory()->create();
    $token = mobileMemberToken($member);
    $otherToken = mobileMemberToken($other);
    $this->getJson('/api/v1/qr-card/image', mobileHeaders())->assertUnauthorized();
    $this->getJson('/api/v1/qr-card', mobileHeaders($token))->assertOk()->assertJsonPath('data.image_path', '/api/v1/qr-card/image')
        ->assertJsonPath('data.profile.number', $member->member->number)->assertJsonMissingPath('data.payload')->assertJsonMissingPath('data.digest')->assertJsonPath('data.membership', null);
    $this->getJson('/api/v1/visits', mobileHeaders())->assertUnauthorized();
    $this->getJson('/api/v1/visits', mobileHeaders($token))->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/visits/recent', mobileHeaders($token))->assertOk()->assertJsonCount(0, 'data.visits');
    $image = $this->get('/api/v1/qr-card/image', mobileHeaders($token))->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml')->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertSee('<svg', false)->assertDontSee(MemberQrIdentifier::PREFIX);
    expect($image->headers->getCacheControlDirective('no-store'))->toBeTrue();
    $otherImage = $this->get('/api/v1/qr-card/image', mobileHeaders($otherToken))->assertOk();
    expect($image->getContent())->not->toBe($otherImage->getContent());
    app(MemberQrCards::class)->revoke($member->member, $member);
    $this->getJson('/api/v1/qr-card', mobileHeaders($token))->assertOk()->assertJsonPath('data.image_path', null);
    $this->getJson('/api/v1/qr-card/image', mobileHeaders($token))->assertNotFound();
});

it('keeps training reservations separate from gym entry and only deducts for authorized attendance once', function () {
    $this->freezeTime();
    config([
        'payments.fulfillment.mode' => 'synthetic', 'payments.fulfillment.business_cutoff' => '04:00',
        'training.mode' => 'synthetic', 'training.validity_rule' => 'confirmation_to_expiry_by_session_start',
        'training.cancellation_minutes' => 60, 'training.missed_rule' => 'record_only',
    ]);
    $member = User::factory()->create();
    $other = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $token = mobileMemberToken($member);
    $otherToken = mobileMemberToken($other);
    $service = TrainingService::create(['name' => 'Synthetic class', 'kind' => 'group', 'active' => true]);
    $coach = CoachProfile::create(['name' => 'Private coach name', 'active' => true,
        'availability' => array_map(fn ($day) => ['day' => $day, 'opens' => '00:00', 'closes' => '24:00'], range(1, 7)),
    ]);
    $coach->services()->attach($service);
    $attributes = [
        'coach_profile_id' => $coach->id, 'training_service_id' => $service->id, 'title' => 'Synthetic training',
        'starts_at' => now()->addHours(3), 'ends_at' => now()->addHours(4), 'capacity' => 2, 'fee_cents' => 0, 'venue' => 'Synthetic venue', 'open' => true,
    ];
    $slot = ScheduledSession::create($attributes);
    $overlap = ScheduledSession::create([...$attributes, 'starts_at' => now()->addHours(3)->addMinutes(10)]);
    $offering = mobileOffering(['type' => 'training_package', 'name' => 'Synthetic prepaid sessions', 'duration' => 7, 'duration_unit' => 'days']);
    $package = PrepaidPackage::create(['service_offering_id' => $offering->id, 'credits' => 2]);
    $package->services()->attach($service);
    $cash = PaymentMethod::create(['channel' => 'cash', 'name' => 'Synthetic cash', 'active' => true]);
    $purchase = app(RequestOffering::class)->submit($member->member, $offering, 'base', 50000, 'purchase');
    app(ConfirmPayment::class)->confirm(app(RecordPayment::class)->submit($purchase, $cash, $admin), $admin);

    $this->getJson('/api/v1/training/sessions?kind=group', mobileHeaders($token))->assertOk()
        ->assertJsonPath('data.0.id', $slot->id)->assertJsonMissingPath('data.0.coach')->assertJsonMissingPath('data.0.coach_profile_id');
    $this->getJson('/api/v1/training/sessions?kind=personal', mobileHeaders($token))->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/training/sessions?kind=other', mobileHeaders($token))->assertUnprocessable();
    $slotPath = '/api/v1/training/sessions/'.$slot->id;
    $this->getJson($slotPath, mobileHeaders($token))->assertOk()->assertJsonPath('data.session.spots_remaining', 2);
    $this->postJson($slotPath.'/bookings', [], mobileHeaders($otherToken))->assertUnprocessable()->assertJsonValidationErrors('booking');
    $booking = $this->postJson($slotPath.'/bookings', [], mobileHeaders($token))->assertCreated()->assertJsonMissingPath('data.session.coach')->json('data.id');
    $this->getJson('/api/v1/dashboard', mobileHeaders($token))->assertOk()
        ->assertJsonPath('data.prepaid_sessions_remaining', 2)->assertJsonPath('data.upcoming_bookings.0.id', $slot->id)
        ->assertJsonMissingPath('data.upcoming_bookings.0.coach_profile_id')->assertJsonMissingPath('data.upcoming_bookings.0.coach');
    $this->getJson('/api/v1/dashboard', mobileHeaders($otherToken))->assertOk()
        ->assertJsonPath('data.prepaid_sessions_remaining', 0)->assertJsonCount(0, 'data.upcoming_bookings');
    $this->postJson($slotPath.'/bookings', [], mobileHeaders($token))->assertOk()->assertJsonPath('data.id', $booking);
    $this->postJson('/api/v1/training/sessions/'.$overlap->id.'/bookings', [], mobileHeaders($token))->assertUnprocessable()->assertJsonValidationErrors('booking');
    $this->getJson('/api/v1/training/prepaid-balances', mobileHeaders($token))->assertOk()->assertJsonPath('data.0.credits_remaining', 2)
        ->assertJsonPath('data.0.credits_held', 1);
    $this->assertDatabaseCount('membership_terms', 0);
    $this->assertDatabaseCount('gym_visits', 0);
    $this->assertDatabaseCount('session_deductions', 0);

    $bookingPath = '/api/v1/training/bookings/'.$booking;
    $this->getJson($bookingPath, mobileHeaders($otherToken))->assertNotFound();
    $this->postJson($bookingPath.'/cancel', [], mobileHeaders($otherToken))->assertNotFound();
    $this->postJson($bookingPath.'/cancel', [], mobileHeaders($token))->assertOk()->assertJsonPath('data.status', 'cancelled');
    $this->postJson($bookingPath.'/cancel', [], mobileHeaders($token))->assertOk();
    $this->getJson('/api/v1/training/prepaid-balances', mobileHeaders($token))->assertOk()->assertJsonPath('data.0.credits_held', 0);
    $booking = $this->postJson($slotPath.'/bookings', [], mobileHeaders($token))->assertCreated()->json('data.id');
    $this->travelTo($slot->starts_at->addMinute());

    mobileHeaders();
    $this->actingAs($member, 'web')->post(route('admin.training.bookings.attendance', $booking), ['outcome' => 'attended'])->assertForbidden();
    $this->actingAs($admin, 'web')->get(route('admin.training.calendar'))->assertOk();
    for ($attempt = 0; $attempt < 2; $attempt++) {
        $this->post(route('admin.training.bookings.attendance', $booking), ['outcome' => 'attended'])->assertRedirect()->assertSessionHasNoErrors();
    }
    $this->assertDatabaseCount('session_deductions', 1);
    $this->getJson('/api/v1/training/attendance', mobileHeaders($token))->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.attendance.credit_deducted', true)->assertJsonMissingPath('data.0.attendance.recorded_by');
    $this->getJson('/api/v1/training/attendance', mobileHeaders($otherToken))->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/training/prepaid-balances', mobileHeaders($token))->assertOk()->assertJsonPath('data.0.credits_remaining', 1);
});

it('enforces expiration, role, archive, bearer-only access and authentication limits', function () {
    $admin = User::factory()->admin()->create();
    $member = User::factory()->create();
    $archived = User::factory()->create();
    $archivedToken = mobileMemberToken($archived);
    $archived->member->forceFill(['archived_at' => now()])->save();
    $this->getJson('/api/v1/auth/me', mobileHeaders($archivedToken))->assertForbidden();
    $this->getJson('/api/v1/auth/me', mobileHeaders(mobileMemberToken($admin)))->assertForbidden();
    $expired = $member->createToken('expired', [MobileMember::ACCESS], now()->subSecond())->plainTextToken;
    $this->getJson('/api/v1/auth/me', mobileHeaders($expired))->assertUnauthorized();
    $unrelated = $member->createToken('irrelevant', ['*'], now()->addHour())->plainTextToken;
    $this->getJson('/api/v1/auth/me', mobileHeaders($unrelated))->assertForbidden();
    $this->get('/api/v1/auth/me', mobileHeaders())->assertUnauthorized()->assertJsonPath('code', 'unauthenticated');
    $this->actingAs($member, 'web')->getJson('/api/v1/auth/me')->assertUnauthorized();
    $this->get(route('member.dashboard'))->assertOk();

    $invalid = ['email' => 'missing@example.test', 'password' => 'password', 'device_name' => 'Demo'];
    $expected = $this->postJson('/api/v1/auth/login', $invalid, mobileHeaders())->assertUnauthorized()->json();
    foreach ([$admin, $archived] as $account) {
        $this->postJson('/api/v1/auth/login', mobileCredentials($account), mobileHeaders())->assertUnauthorized()->assertExactJson($expected);
    }
    for ($attempt = 0; $attempt < 4; $attempt++) {
        $this->postJson('/api/v1/auth/login', $invalid, mobileHeaders())->assertUnauthorized();
    }
    $this->postJson('/api/v1/auth/login', $invalid, mobileHeaders())->assertTooManyRequests()
        ->assertJsonPath('code', 'rate_limited')->assertHeader('Retry-After');
});

it('expires verification tokens and rejects an expired OTP using a fresh verification token', function () {
    Notification::fake();
    $this->freezeTime();
    $user = User::factory()->unverified()->create();
    $token = $this->postJson('/api/v1/auth/login', mobileCredentials($user), mobileHeaders())->assertOk()->json('data.token');
    $this->postJson('/api/v1/auth/resend-otp', [], mobileHeaders($token))->assertAccepted();
    $this->travel(11)->minutes();
    $this->postJson('/api/v1/auth/verify-email', ['code' => '000000'], mobileHeaders($token))->assertUnauthorized();

    $fresh = $this->postJson('/api/v1/auth/login', mobileCredentials($user), mobileHeaders())->assertOk()->json('data.token');
    $this->postJson('/api/v1/auth/verify-email', ['code' => '000000'], mobileHeaders($fresh))
        ->assertUnprocessable()->assertJsonPath('code', 'invalid_verification_code');
    $this->postJson('/api/v1/auth/logout', [], mobileHeaders($fresh))->assertNoContent();
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('cannot use mobile login as a way around enrolled two-factor authentication', function () {
    $member = User::factory()->withTwoFactor()->create();
    $this->postJson('/api/v1/auth/login', mobileCredentials($member), mobileHeaders())
        ->assertUnprocessable()->assertJsonPath('code', 'two_factor_required')->assertJsonMissingPath('data.token');
    $this->postJson('/api/v1/auth/login', [...mobileCredentials($member), 'recovery_code' => 'recovery-code-1'], mobileHeaders())
        ->assertOk()->assertJsonPath('data.verification_required', false);
    $this->postJson('/api/v1/auth/login', [...mobileCredentials($member), 'recovery_code' => 'recovery-code-1'], mobileHeaders())
        ->assertUnprocessable()->assertJsonPath('code', 'two_factor_required');
    expect($member->tokens()->count())->toBe(1);
});

it('consumes a reset link once and revokes every device token', function () {
    config(['jfitness.legacy_member_web' => false]);
    Notification::fake();
    $member = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $firstToken = mobileMemberToken($member);
    $secondToken = mobileMemberToken($member);

    $first = $this->postJson('/api/v1/auth/forgot-password', ['email' => $member->email], mobileHeaders())->assertAccepted()->json();
    $this->postJson('/api/v1/auth/forgot-password', ['email' => 'nobody@example.test'], mobileHeaders())->assertAccepted()->assertExactJson($first);
    $this->postJson('/api/v1/auth/forgot-password', ['email' => $admin->email], mobileHeaders())->assertAccepted()->assertExactJson($first);
    Notification::assertSentTo($member, ResetPassword::class);
    Notification::assertNotSentTo($admin, ResetPassword::class);
    $token = Notification::sent($member, ResetPassword::class)->sole()->token;

    $form = ['email' => $member->email, 'token' => $token, 'password' => 'new-test-password', 'password_confirmation' => 'new-test-password'];
    $this->postJson('/api/v1/auth/reset-password', $form, mobileHeaders())->assertNoContent();
    $this->postJson('/api/v1/auth/reset-password', $form, mobileHeaders())->assertUnprocessable()->assertJsonPath('code', 'invalid_reset_token');
    $this->getJson('/api/v1/auth/me', mobileHeaders($firstToken))->assertUnauthorized();
    $this->getJson('/api/v1/auth/me', mobileHeaders($secondToken))->assertUnauthorized();
    $adminToken = Password::createToken($admin);
    $this->postJson('/api/v1/auth/reset-password', [...$form, 'email' => $admin->email, 'token' => $adminToken], mobileHeaders())
        ->assertUnprocessable()->assertJsonPath('code', 'invalid_reset_token');

    $this->post('/login', ['email' => $member->email, 'password' => 'new-test-password'])
        ->assertSessionHasErrors('email');
    $this->postJson('/api/v1/auth/login', [...mobileCredentials($member), 'password' => 'new-test-password'], mobileHeaders())
        ->assertOk()->assertJsonPath('data.verification_required', false);
});

it('rejects production HTTP and returns a consistent API error for unknown routes', function () {
    app()->instance('env', 'production');
    try {
        $this->postJson('http://localhost/api/v1/auth/login', [])->assertStatus(426)->assertJsonPath('code', 'https_required');
        $this->getJson('https://localhost/api/v1/missing')->assertNotFound()->assertJsonPath('code', 'not_found');
    } finally {
        app()->instance('env', 'testing');
    }
});
