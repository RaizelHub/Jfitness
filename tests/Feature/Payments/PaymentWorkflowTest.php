<?php

use App\Models\Member;
use App\Models\MembershipTerm;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\PurchaseRequest;
use App\Models\Receipt;
use App\Models\ServiceOffering;
use App\Models\User;
use App\Services\ConfirmPayment;
use App\Services\FulfillmentPolicy;
use App\Services\RecordPayment;
use App\Services\RequestOffering;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function paymentOffer(array $attributes = []): ServiceOffering
{
    return ServiceOffering::create([
        'name' => 'Synthetic payment plan',
        'type' => 'membership',
        'base_price_cents' => 125050,
        'duration' => 1,
        'duration_unit' => 'months',
        'entry_privileges' => 'Synthetic staffed hours',
        'published' => true,
        ...$attributes,
    ]);
}

function paymentMethod(array $attributes = []): PaymentMethod
{
    return PaymentMethod::create(['channel' => 'cash', 'name' => 'Synthetic cash', 'active' => true, ...$attributes]);
}

function paymentPurchase(User $user, ServiceOffering $offering, string $purpose = 'purchase'): PurchaseRequest
{
    return app(RequestOffering::class)->submit($user->member, $offering, 'base', $offering->base_price_cents, $purpose);
}

function paymentProof(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('synthetic.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aQL8AAAAASUVORK5CYII='));
}

function paymentPolicy(): void
{
    config(['payments.fulfillment.mode' => 'synthetic', 'payments.fulfillment.business_cutoff' => '04:00']);
}

function paymentPriorTerm(Member $member, ServiceOffering $offer, CarbonImmutable $end): MembershipTerm
{
    $term = new MembershipTerm;
    $term->forceFill([
        'service_offering_id' => $offer->id, 'service_type' => 'membership',
        'starts_at' => $end->subMonthNoOverflow(), 'expires_at' => $end,
        'snapshot' => ['offering' => ['name' => $offer->name], 'total_cents' => $offer->base_price_cents],
    ]);
    $member->terms()->save($term);

    return $term;
}

it('accepts member evidence privately and grants no entitlement while pending', function () {
    Storage::fake('payment_evidence');
    $method = paymentMethod(['channel' => 'gcash', 'name' => 'Synthetic GCash', 'requires_reference' => true, 'requires_evidence' => true, 'unique_reference' => true]);
    $user = User::factory()->create();
    $purchase = paymentPurchase($user, paymentOffer());
    $route = route('member.payments.store', $purchase);

    $this->actingAs($user)->post($route, ['payment_method_id' => $method->id])->assertSessionHasErrors('reference');
    $this->post($route, ['payment_method_id' => $method->id, 'reference' => 'DEMO1'])->assertSessionHasErrors('evidence');
    $this->post($route, ['payment_method_id' => $method->id, 'reference' => 'DEMO1', 'evidence' => paymentProof(), 'amount_cents' => 1])
        ->assertSessionHasErrors('amount_cents');
    $this->post($route, ['payment_method_id' => $method->id, 'reference' => 'DEMO1', 'evidence' => paymentProof()])->assertRedirect();

    $payment = Payment::query()->sole();
    Storage::disk('payment_evidence')->assertExists($payment->evidence_path);
    expect($payment->status)->toBe('pending')->and($payment->amount_cents)->toBe($purchase->total_cents);
    $this->assertDatabaseCount('membership_terms', 0);
    $this->assertDatabaseCount('receipts', 0);
    $this->assertDatabaseHas('payment_status_history', ['payment_id' => $payment->id, 'actor_id' => $user->id, 'status' => 'pending']);
    $this->get(route('member.payments.show', $payment))->assertInertia(fn (Assert $page) => $page
        ->missing('payment.evidence_path')->missing('payment.evidence_mime')->missing('payment.reference_key')->where('hasEvidence', true));
});

it('rejects unsupported, mislabeled and oversized evidence without storing a payment', function () {
    Storage::fake('payment_evidence');
    $method = paymentMethod(['channel' => 'maya', 'requires_evidence' => true]);
    $member = User::factory()->create();
    $purchase = paymentPurchase($member, paymentOffer());
    $this->actingAs($member);

    foreach ([
        UploadedFile::fake()->createWithContent('spoof.png', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
        UploadedFile::fake()->create('large.png', 5200, 'image/png'),
        UploadedFile::fake()->create('unsafe.pdf', 3, 'application/pdf'),
    ] as $upload) {
        $this->post(route('member.payments.store', $purchase), ['payment_method_id' => $method->id, 'evidence' => $upload])->assertSessionHasErrors('evidence');
    }

    $this->assertDatabaseCount('payments', 0);
    expect(Storage::disk('payment_evidence')->allFiles())->toBeEmpty();
});

it('enforces reliable reference uniqueness within the channel and cleans rejected duplicate uploads', function () {
    Storage::fake('payment_evidence');
    $first = paymentMethod(['channel' => 'gcash', 'requires_reference' => true, 'requires_evidence' => true, 'unique_reference' => true]);
    $other = paymentMethod(['channel' => 'maya', 'requires_reference' => true, 'requires_evidence' => true, 'unique_reference' => true]);
    $offering = paymentOffer();
    $member = User::factory()->create();
    $another = User::factory()->create();
    $one = paymentPurchase($member, $offering);
    $two = paymentPurchase($another, $offering);

    $this->actingAs($member)->post(route('member.payments.store', $one), ['payment_method_id' => $first->id, 'reference' => 'DEMO 123', 'evidence' => paymentProof()])->assertRedirect();
    $this->actingAs($another)->post(route('member.payments.store', $two), ['payment_method_id' => $first->id, 'reference' => 'demo123', 'evidence' => paymentProof()])->assertSessionHasErrors('reference');
    expect(Storage::disk('payment_evidence')->allFiles())->toHaveCount(1);

    $this->post(route('member.payments.store', $two), ['payment_method_id' => $other->id, 'reference' => 'demo123', 'evidence' => paymentProof()])->assertRedirect();
    $this->assertDatabaseCount('payments', 2);
    expect(Storage::disk('payment_evidence')->allFiles())->toHaveCount(2);
});

it('restricts cash recording and keeps it pending until staff verify receipt of funds', function () {
    paymentMethod();
    $member = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $purchase = paymentPurchase($member, paymentOffer());

    $this->actingAs($member)->post(route('admin.payments.cash.store', $purchase), ['cash_received' => '1'])->assertForbidden();
    $this->actingAs($admin)->post(route('admin.payments.cash.store', $purchase), [])->assertSessionHasErrors('cash_received');
    $this->post(route('admin.payments.cash.store', $purchase), ['cash_received' => '1', 'amount_cents' => 1])->assertSessionHasErrors('amount_cents');
    $this->post(route('admin.payments.cash.store', $purchase), ['cash_received' => '1'])->assertRedirect();
    $this->post(route('admin.payments.cash.store', $purchase), ['cash_received' => '1'])->assertSessionHasErrors('payment_method_id');

    $payment = Payment::query()->sole();
    expect($payment->status)->toBe('pending')->and($payment->amount_cents)->toBe(125050);
    $this->assertDatabaseCount('membership_terms', 0);
});

it('confirms once, keeps the historical quote and creates one receipt with the matching entitlement', function () {
    paymentPolicy();
    $this->travelTo(CarbonImmutable::parse('2027-01-31 03:45:00', 'UTC'));
    $offer = paymentOffer();
    $member = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $purchase = paymentPurchase($member, $offer);
    $method = paymentMethod();
    $payment = app(RecordPayment::class)->submit($purchase, $method, $admin);
    $offer->update(['base_price_cents' => 99999, 'duration' => 8, 'name' => 'Changed title']);
    $method->update(['name' => 'Changed method']);

    $this->actingAs($admin)->post(route('admin.payments.confirm', $payment), [])->assertSessionHasErrors('funds_verified');
    $this->post(route('admin.payments.confirm', $payment), ['funds_verified' => '1'])->assertRedirect();
    $receipt = Receipt::query()->sole();
    $this->post(route('admin.payments.confirm', $payment), ['funds_verified' => '1'])->assertRedirect(route('admin.receipts.show', $receipt));

    $term = MembershipTerm::query()->sole();
    expect($receipt->amount_cents)->toBe(125050)
        ->and($receipt->snapshot['offering']['name'])->toBe('Synthetic payment plan')
        ->and($receipt->snapshot['payment_method']['name'])->toBe('Synthetic cash')
        ->and($receipt->snapshot['verifier']['name'])->toBe($admin->name)
        ->and($term->starts_at->toIso8601String())->toBe('2027-01-31T03:45:00+00:00')
        ->and($term->expires_at->toIso8601String())->toBe('2027-02-28T03:45:00+00:00');
    $this->assertDatabaseCount('receipts', 1);
    $this->assertDatabaseCount('membership_terms', 1);
    $this->assertDatabaseHas('purchase_requests', ['id' => $purchase->id, 'status' => 'paid']);
    $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'confirmed', 'verified_by' => $admin->id]);
    $this->assertDatabaseCount('payment_status_history', 2);
});

it('rejects an unapproved fulfillment policy and leaves the payment pending', function () {
    $member = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $payment = app(RecordPayment::class)->submit(paymentPurchase($member, paymentOffer()), paymentMethod(), $admin);

    $this->actingAs($admin)->post(route('admin.payments.confirm', $payment), ['funds_verified' => '1'])->assertSessionHasErrors('decision');
    paymentPolicy();
    app()->instance('env', 'local');
    expect(FulfillmentPolicy::configured())->toBeNull();

    expect($payment->fresh()->status)->toBe('pending');
    $this->assertDatabaseCount('receipts', 0);
    $this->assertDatabaseCount('membership_terms', 0);
});

it('rejects payments with a staff reason without producing a receipt or entitlement', function () {
    paymentPolicy();
    $admin = User::factory()->admin()->create();
    $member = User::factory()->create();
    $purchase = paymentPurchase($member, paymentOffer());
    $method = paymentMethod();
    $payment = app(RecordPayment::class)->submit($purchase, $method, $admin);

    $this->actingAs($admin)->post(route('admin.payments.reject', $payment), ['reason' => 'Synthetic funds not received'])
        ->assertRedirect(route('admin.payments.show', $payment));
    $this->post(route('admin.payments.confirm', $payment), ['funds_verified' => '1'])->assertSessionHasErrors('decision');

    $this->actingAs($member)->get(route('member.payments.show', $payment))->assertInertia(fn (Assert $page) => $page
        ->where('payment.status', 'rejected')->where('payment.rejection_reason', 'Synthetic funds not received'));
    $this->assertDatabaseHas('payment_status_history', ['payment_id' => $payment->id, 'actor_id' => $admin->id, 'status' => 'rejected']);
    expect($purchase->fresh()->status)->toBe('pending_payment');
    $this->assertDatabaseCount('receipts', 0);
    $this->assertDatabaseCount('membership_terms', 0);
});

it('allows only owners or gym admins to view receipts and private evidence', function () {
    Storage::fake('payment_evidence');
    paymentPolicy();
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $method = paymentMethod(['channel' => 'gcash']);
    $purchase = paymentPurchase($owner, paymentOffer());
    $payment = app(RecordPayment::class)->submit($purchase, $method, $owner, evidence: paymentProof());

    $this->actingAs($owner)->post(route('admin.payments.confirm', $payment), ['funds_verified' => '1'])->assertForbidden();
    $receipt = app(ConfirmPayment::class)->confirm($payment, $admin);
    $this->actingAs($other)->get(route('member.payments.create', $purchase))->assertForbidden();
    $this->get(route('member.payments.evidence', $payment))->assertForbidden();
    $this->get(route('member.receipts.show', $receipt))->assertForbidden();
    $this->actingAs($owner)->get(route('member.payments.evidence', $payment))->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->get(route('member.receipts.show', $receipt))->assertInertia(fn (Assert $page) => $page
        ->missing('receipt.snapshot.fulfillment_policy')->where('receipt.number', $receipt->number));
    $this->actingAs($admin)->get(route('admin.payments.evidence', $payment))->assertOk();
    $this->get(route('admin.receipts.show', $receipt))->assertOk();
});

it('extends an early renewal from the existing expiry exactly once and restarts an expired plan on confirmation', function () {
    paymentPolicy();
    $confirmed = CarbonImmutable::parse('2027-03-01 02:00:00', 'UTC');
    $this->travelTo($confirmed);
    $member = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $offer = paymentOffer(['duration' => 3, 'duration_unit' => 'days']);
    $cash = paymentMethod();
    $earlier = paymentPriorTerm($member->member, $offer, $confirmed->addDay());
    $request = paymentPurchase($member, $offer, 'renewal');
    $payment = app(RecordPayment::class)->submit($request, $cash, $admin);
    $service = app(ConfirmPayment::class);
    $receipt = $service->confirm($payment, $admin);
    expect($service->confirm($payment, $admin)->id)->toBe($receipt->id);

    $renewed = MembershipTerm::query()->where('purchase_request_id', $request->id)->sole();
    expect($renewed->starts_at->toIso8601String())->toBe($earlier->expires_at->toIso8601String())
        ->and($renewed->expires_at->toIso8601String())->toBe($confirmed->addDays(4)->toIso8601String());
    $this->assertDatabaseCount('membership_terms', 2);

    $this->travelTo($confirmed->addDays(9));
    $request = paymentPurchase($member, $offer, 'renewal');
    $service->confirm(app(RecordPayment::class)->submit($request, $cash, $admin), $admin);

    $restarted = MembershipTerm::query()->where('purchase_request_id', $request->id)->sole();
    expect($restarted->starts_at->toIso8601String())->toBe($confirmed->addDays(9)->toIso8601String())
        ->and($restarted->expires_at->toIso8601String())->toBe($confirmed->addDays(12)->toIso8601String());
});

it('fulfills day passes using saved duration and reconciles exact amounts across a synthetic business cutoff', function () {
    paymentPolicy();
    $at = CarbonImmutable::parse('2026-12-11 19:59:59', 'UTC');
    $this->travelTo($at);
    $admin = User::factory()->admin()->create();
    $cash = paymentMethod();
    $pass = paymentOffer(['type' => 'day_pass', 'duration' => 6, 'duration_unit' => 'hours', 'base_price_cents' => 2317]);
    $member = User::factory()->create();
    $one = paymentPurchase($member, $pass);
    $service = app(ConfirmPayment::class);
    $first = $service->confirm(app(RecordPayment::class)->submit($one, $cash, $admin), $admin);

    expect($first->getAttribute('business_date'))->toBe('2026-12-11');
    $term = $member->member->entitlements()->sole();
    expect($term->expires_at->toIso8601String())->toBe($at->addHours(6)->toIso8601String());
    expect($member->member->terms()->exists())->toBeFalse();

    $this->travel(1)->second();
    $second = $service->confirm(app(RecordPayment::class)->submit(paymentPurchase($member, $pass), $cash, $admin), $admin);
    expect($second->getAttribute('business_date'))->toBe('2026-12-12');
    expect((int) Receipt::query()->sum('amount_cents'))->toBe(4634)
        ->and((int) Payment::query()->where('status', 'confirmed')->sum('amount_cents'))->toBe(4634);
    $this->actingAs($member)->get(route('member.membership.index'))->assertInertia(fn (Assert $page) => $page
        ->has('activePasses', 2)->where('membershipStatus', 'none'));
});

it('rolls back every related write if receipt creation fails', function () {
    paymentPolicy();
    $admin = User::factory()->admin()->create();
    $purchase = paymentPurchase(User::factory()->create(), paymentOffer());
    $payment = app(RecordPayment::class)->submit($purchase, paymentMethod(), $admin);

    Receipt::creating(fn () => throw new RuntimeException('Synthetic receipt failure'));
    expect(fn () => app(ConfirmPayment::class)->confirm($payment, $admin))->toThrow(RuntimeException::class);

    expect($payment->fresh()->status)->toBe('pending')->and($purchase->fresh()->status)->toBe('pending_payment');
    $this->assertDatabaseCount('membership_terms', 0);
    $this->assertDatabaseCount('receipts', 0);
    $this->assertDatabaseCount('payment_status_history', 1);
});

it('protects approved payment method configuration and checks stored payment amounts', function () {
    paymentPolicy();
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('admin.payment-methods.store'), ['channel' => 'cash'])->assertForbidden();
    $this->actingAs($admin)->post(route('admin.payment-methods.store'), [
        'channel' => 'cash', 'name' => 'Synthetic cash', 'active' => '1',
        'requires_reference' => '0', 'requires_evidence' => '0', 'unique_reference' => '0',
    ])->assertRedirect();

    $payment = app(RecordPayment::class)->submit(paymentPurchase($user, paymentOffer()), PaymentMethod::query()->sole(), $admin);
    $payment->forceFill(['amount_cents' => 1])->save();
    expect(fn () => app(ConfirmPayment::class)->confirm($payment, $admin))->toThrow(ValidationException::class);
    $this->assertDatabaseCount('membership_terms', 0);
    $this->assertDatabaseCount('receipts', 0);
});
