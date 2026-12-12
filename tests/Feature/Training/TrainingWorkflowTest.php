<?php

use App\Events\TrainingEvent;
use App\Models\CoachProfile;
use App\Models\MemberPrepaidPackage;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\PrepaidPackage;
use App\Models\ScheduledSession;
use App\Models\ServiceOffering;
use App\Models\SessionDeduction;
use App\Models\TrainingService;
use App\Models\User;
use App\Services\ConfirmPayment;
use App\Services\GymEntry;
use App\Services\MemberQrCards;
use App\Services\RecordPayment;
use App\Services\RequestOffering;
use App\Services\TrainingBookings;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-14 08:00:00 UTC'));
    config([
        'payments.fulfillment.mode' => 'synthetic',
        'payments.fulfillment.business_cutoff' => '04:00',
        'training.mode' => 'synthetic',
        'training.validity_rule' => 'confirmation_to_expiry_by_session_start',
        'training.cancellation_minutes' => 60,
        'training.missed_rule' => 'record_only',
    ]);
});

function trainingService(string $kind = 'group'): TrainingService
{
    return TrainingService::create(['name' => 'Synthetic '.$kind, 'kind' => $kind, 'active' => true]);
}

function trainingCoach(TrainingService $service): CoachProfile
{
    $coach = CoachProfile::create(['name' => 'Synthetic coach', 'active' => true,
        'availability' => array_map(fn ($day) => ['day' => $day, 'opens' => '00:00', 'closes' => '24:00'], range(1, 7)),
    ]);
    $coach->services()->attach($service);

    return $coach;
}

function trainingSession(TrainingService $service, int $hours = 3, int $capacity = 1): ScheduledSession
{
    return ScheduledSession::create([
        'coach_profile_id' => trainingCoach($service)->id, 'training_service_id' => $service->id, 'title' => 'Synthetic session',
        'starts_at' => now()->addHours($hours), 'ends_at' => now()->addHours($hours)->addHour(),
        'capacity' => $capacity, 'fee_cents' => 40000, 'venue' => 'Synthetic venue', 'open' => true,
    ]);
}

function trainingPackage(TrainingService $service, int $credits = 2): PrepaidPackage
{
    $offering = ServiceOffering::create([
        'type' => 'training_package', 'name' => 'Synthetic training package', 'base_price_cents' => 120000, 'duration' => 7,
        'duration_unit' => 'days', 'benefits' => 'Synthetic terms', 'entry_privileges' => '', 'published' => true,
    ]);
    $package = PrepaidPackage::create(['service_offering_id' => $offering->id, 'credits' => $credits]);
    $package->services()->attach($service);

    return $package;
}

function trainingPayment(User $owner, User $admin, PrepaidPackage $package): Payment
{
    $method = PaymentMethod::firstOrCreate(['channel' => 'cash'], ['name' => 'Synthetic cash', 'active' => true]);
    $purchase = app(RequestOffering::class)->submit($owner->member, $package->offering, 'base', 120000, 'purchase');

    return app(RecordPayment::class)->submit($purchase, $method, $admin);
}

function trainingBalance(User $owner, User $admin, PrepaidPackage $package): MemberPrepaidPackage
{
    app(ConfirmPayment::class)->confirm(trainingPayment($owner, $admin, $package), $admin);

    return $owner->member->prepaidPackages()->sole();
}

it('manages private coach photos, training services and availability through authorized routes', function () {
    Storage::fake('local');
    $admin = User::factory()->admin()->create();
    $member = User::factory()->create();
    $this->actingAs($member)->get(route('admin.training.calendar'))->assertForbidden();
    $this->actingAs($admin)->post(route('admin.training.services.store'), ['name' => 'Synthetic class', 'kind' => 'group', 'active' => true])->assertRedirect();
    $service = TrainingService::query()->sole();
    $input = ['name' => 'Synthetic coach', 'active' => true, 'biography' => 'Synthetic biography',
        'qualifications' => 'Synthetic qualifications', 'specializations' => 'Synthetic focus',
        'service_ids' => [$service->id], 'availability' => [['day' => 1, 'opens' => '08:00', 'closes' => '07:00']],
    ];
    $this->post(route('admin.training.coaches.store'), $input)->assertSessionHasErrors('availability.0.closes');
    $input['availability'][0]['closes'] = '24:00';
    $input['photo'] = UploadedFile::fake()->createWithContent('fixture.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jEakAAAAASUVORK5CYII='));
    $this->post(route('admin.training.coaches.store'), $input)->assertRedirect(route('admin.training.coaches.index'))->assertSessionHasNoErrors();
    $coach = CoachProfile::query()->sole();
    Storage::disk('local')->assertExists($coach->photo_path);
    $this->actingAs($member)->get(route('member.training.coaches.photo', $coach))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->get(route('member.training.index', ['tab' => 'coaches']))->assertInertia(fn (Assert $page) => $page->has('coaches.data', 1)->missing('coaches.data.0.photo_path'));
    unset($input['photo']);
    $input['active'] = false;
    $this->actingAs($admin)->put(route('admin.training.coaches.update', $coach), $input)->assertRedirect();
    $this->actingAs($member)->get(route('member.training.coaches.photo', $coach))->assertNotFound();
});

it('schedules Manila times, rejects coach overlaps and enforces personal capacity', function () {
    $admin = User::factory()->admin()->create();
    $service = trainingService('personal');
    $coach = trainingCoach($service);
    $data = ['coach_profile_id' => $coach->id, 'training_service_id' => $service->id, 'title' => 'Synthetic lesson',
        'local_start' => '2026-12-14T18:00', 'duration' => 60, 'capacity' => 2, 'fee' => '199.95', 'venue' => 'Synthetic room', 'open' => true,
    ];
    $this->actingAs($admin)->post(route('admin.training.sessions.store'), $data)->assertSessionHasErrors('capacity');
    $data['capacity'] = 1;
    $this->post(route('admin.training.sessions.store'), $data)->assertRedirect()->assertSessionHasNoErrors();
    $session = ScheduledSession::query()->sole();
    expect($session->starts_at->toDateTimeString())->toBe('2026-12-14 10:00:00')->and($session->fee_cents)->toBe(19995);
    $this->post(route('admin.training.sessions.store'), [...$data, 'local_start' => '2026-12-14T18:30'])->assertSessionHasErrors('local_start');
    $this->post(route('admin.training.sessions.store'), [...$data, 'local_start' => '2026-12-14T19:00'])->assertSessionHasNoErrors();
    $this->get(route('admin.training.calendar', ['date' => '2026-12-14']))->assertInertia(fn (Assert $page) => $page->has('sessions', 2));
});

it('uses immutable package terms through payment confirmation and issues an idempotent receipt', function () {
    Event::fake([TrainingEvent::class]);
    $admin = User::factory()->admin()->create();
    $member = User::factory()->create();
    $service = trainingService();
    $package = trainingPackage($service);
    $payment = trainingPayment($member, $admin, $package);
    $this->assertDatabaseCount('member_prepaid_packages', 0);
    $this->actingAs($member)->post(route('member.training.sessions.reserve', trainingSession($service)))->assertSessionHasErrors('booking');
    $package->update(['credits' => 7]);
    $package->services()->sync(trainingService('personal'));
    $settler = app(ConfirmPayment::class);
    $receipt = $settler->confirm($payment, $admin);
    expect($settler->confirm($payment, $admin)->id)->toBe($receipt->id)->and($receipt->snapshot['offering']['type'])->toBe('training_package');
    $balance = $member->member->prepaidPackages()->sole();
    expect($balance->credits_remaining)->toBe(2)->and(array_column($balance->snapshot['services'], 'id'))->toBe([$service->id]);
    $this->assertDatabaseCount('membership_terms', 0);
    $this->assertDatabaseHas('receipts', ['id' => $receipt->id, 'membership_term_id' => null, 'member_prepaid_package_id' => $balance->id]);
    $this->get(route('member.receipts.show', $receipt))->assertOk();
    Event::assertDispatchedTimes(TrainingEvent::class, 1);
});

it('manages package publication and protects open sessions from invalidating coach changes', function () {
    $admin = User::factory()->admin()->create();
    $service = trainingService();
    $slot = trainingSession($service);
    $packageInput = ['name' => 'Synthetic group package', 'benefits' => 'Training sessions', 'price' => '1500.25',
        'duration' => 4, 'duration_unit' => 'weeks', 'credits' => 5, 'published' => true, 'service_ids' => [$service->id]];

    $this->actingAs($admin)->post(route('admin.training.packages.store'), $packageInput)->assertRedirect()->assertSessionHasNoErrors();
    $package = PrepaidPackage::query()->sole();
    expect($package->offering->base_price_cents)->toBe(150025);
    $this->put(route('admin.training.packages.update', $package), [...$packageInput, 'published' => false])->assertRedirect();
    expect($package->offering()->sole()->published)->toBeFalse();

    $this->put(route('admin.training.coaches.update', $slot->coach), ['name' => 'Synthetic coach', 'active' => true])
        ->assertSessionHasErrors('availability');
    $this->patch(route('admin.training.sessions.availability', $slot), ['action' => 'close'])->assertRedirect()->assertSessionHasNoErrors();
    $this->put(route('admin.training.coaches.update', $slot->coach), ['name' => 'Synthetic coach', 'active' => true])
        ->assertRedirect()->assertSessionHasNoErrors();
    $this->patch(route('admin.training.sessions.availability', $slot), ['action' => 'open'])->assertSessionHasErrors('action');
    expect($slot->refresh()->open)->toBeFalse();
});

it('places package requests through the member checkout route and keeps them out of gym offerings', function () {
    $member = User::factory()->create();
    $package = trainingPackage(trainingService());
    $this->actingAs($member)->get(route('member.training.index', ['tab' => 'packages']))->assertInertia(fn (Assert $page) => $page->has('packages.data', 1)->where('canBuy', true));
    $this->post(route('member.training.packages.purchase', $package), ['expected_price_cents' => 120000])->assertRedirect();
    $purchase = $member->member->purchaseRequests()->sole();
    $this->assertDatabaseHas('purchase_requests', ['id' => $purchase->id, 'status' => 'pending_payment']);
    $this->assertDatabaseCount('member_prepaid_packages', 0);
    $this->get(route('member.membership.offering', $package->offering))->assertNotFound();
    $this->actingAs(User::factory()->admin()->create())->get(route('admin.offerings.show', $package->offering))->assertNotFound();
});

it('reserves capacity and credits without deducting and rejects overlapping or full reservations', function () {
    $admin = User::factory()->admin()->create();
    $member = User::factory()->create();
    $other = User::factory()->create();
    $service = trainingService();
    $package = trainingPackage($service, 1);
    $balance = trainingBalance($member, $admin, $package);
    trainingBalance($other, $admin, $package);
    $session = trainingSession($service);
    $booking = app(TrainingBookings::class)->reserve($member, $member->member, $session);
    expect(app(TrainingBookings::class)->reserve($member, $member->member, $session)->id)->toBe($booking->id);
    $this->actingAs($other)->post(route('member.training.sessions.reserve', $session))->assertSessionHasErrors('booking');
    $this->actingAs($member)->post(route('member.training.sessions.reserve', trainingSession($service, 3)))->assertSessionHasErrors('booking');
    $this->post(route('member.training.sessions.reserve', trainingSession($service, 6)))->assertSessionHasErrors('booking');
    $this->assertDatabaseCount('session_bookings', 1);
    expect($balance->refresh()->credits_remaining)->toBe(1);
});

it('rejects services outside the confirmed package and the exact expiration boundary', function () {
    $admin = User::factory()->admin()->create();
    $member = User::factory()->create();
    $service = trainingService();
    $balance = trainingBalance($member, $admin, trainingPackage($service));
    $this->actingAs($member)->post(route('member.training.sessions.reserve', trainingSession(trainingService('personal'))))->assertSessionHasErrors('booking');
    $slot = trainingSession($service);
    $slot->update(['starts_at' => $balance->expires_at, 'ends_at' => $balance->expires_at->addHour()]);
    $this->post(route('member.training.sessions.reserve', $slot))->assertSessionHasErrors('booking');
    $this->assertDatabaseCount('session_bookings', 0);
});

it('authorizes cancellation and releases the slot without consuming a credit', function () {
    $admin = User::factory()->admin()->create();
    $member = User::factory()->create();
    $other = User::factory()->create();
    $service = trainingService();
    $balance = trainingBalance($member, $admin, trainingPackage($service, 1));
    $session = trainingSession($service);
    $booking = app(TrainingBookings::class)->reserve($member, $member->member, $session);
    $this->actingAs($other)->get(route('member.training.bookings.show', $booking))->assertForbidden();
    $this->post(route('member.training.bookings.cancel', $booking))->assertForbidden();
    $this->actingAs($member)->get(route('member.training.bookings.show', $booking))->assertOk();
    $this->post(route('member.training.bookings.cancel', $booking))->assertRedirect()->assertSessionHasNoErrors();
    expect($booking->refresh()->status)->toBe('cancelled')->and($balance->refresh()->credits_remaining)->toBe(1);
    $fresh = app(TrainingBookings::class)->reserve($member, $member->member, $session);
    expect($fresh->id)->not->toBe($booking->id);
    $this->travelTo($session->starts_at->subMinutes(59));
    $this->post(route('member.training.bookings.cancel', $fresh))->assertSessionHasErrors('booking');
    expect($fresh->refresh()->status)->toBe('reserved');
});

it('gates activation, bookings, cancellation and missed status by explicit policy', function () {
    $admin = User::factory()->admin()->create();
    $member = User::factory()->create();
    $service = trainingService();
    $package = trainingPackage($service);
    $balance = trainingBalance($member, $admin, $package);
    $payment = trainingPayment($member, $admin, $package);
    $slot = trainingSession($service);
    config(['training.mode' => 'disabled']);
    expect(fn () => app(ConfirmPayment::class)->confirm($payment, $admin))->toThrow(ValidationException::class);
    $this->actingAs($member)->post(route('member.training.sessions.reserve', $slot))->assertSessionHasErrors('booking');
    config(['training.mode' => 'synthetic', 'training.cancellation_minutes' => null, 'training.missed_rule' => null]);
    $booking = app(TrainingBookings::class)->reserve($member, $member->member, $slot);
    $this->post(route('member.training.bookings.cancel', $booking))->assertSessionHasErrors('booking');
    $this->travelTo($slot->ends_at->addMinute());
    $this->actingAs($admin)->post(route('admin.training.bookings.attendance', $booking), ['outcome' => 'missed'])->assertSessionHasErrors('outcome');
    expect($booking->refresh()->status)->toBe('reserved')->and($balance->refresh()->credits_remaining)->toBe(2);
});

it('deducts exactly once for eligible attendance and records a missed booking without deduction', function () {
    $admin = User::factory()->admin()->create();
    $member = User::factory()->create();
    $service = trainingService();
    $balance = trainingBalance($member, $admin, trainingPackage($service));
    $slot = trainingSession($service);
    $second = trainingSession($service, 6);
    $bookings = app(TrainingBookings::class);
    $attended = $bookings->reserve($member, $member->member, $slot);
    $missed = $bookings->reserve($member, $member->member, $second);
    $this->actingAs($member)->post(route('admin.training.bookings.attendance', $attended), ['outcome' => 'attended'])->assertForbidden();
    $this->actingAs($admin)->post(route('admin.training.bookings.attendance', $attended), ['outcome' => 'attended'])->assertSessionHasErrors('outcome');
    $this->travelTo($second->ends_at->addMinute());
    $this->post(route('admin.training.bookings.attendance', $attended), ['outcome' => 'attended'])->assertRedirect();
    $this->post(route('admin.training.bookings.attendance', $attended), ['outcome' => 'attended'])->assertRedirect();
    $this->post(route('admin.training.bookings.attendance', $missed), ['outcome' => 'missed'])->assertRedirect();
    $this->assertDatabaseHas('session_deductions', ['member_prepaid_package_id' => $balance->id, 'balance_before' => 2, 'balance_after' => 1]);
    $this->assertDatabaseCount('attendance_outcomes', 2);
    $this->assertDatabaseCount('session_deductions', 1);
    expect($balance->refresh()->credits_remaining)->toBe(1)->and($missed->refresh()->status)->toBe('missed');
    $this->actingAs($member)->get(route('member.training.index', ['tab' => 'history']))->assertInertia(fn (Assert $page) => $page->has('bookings.data', 2));
});

it('rolls back attendance, the deduction and its event when a write fails', function () {
    $admin = User::factory()->admin()->create();
    $member = User::factory()->create();
    $service = trainingService();
    $balance = trainingBalance($member, $admin, trainingPackage($service, 1));
    $slot = trainingSession($service);
    $engine = app(TrainingBookings::class);
    $booking = $engine->reserve($member, $member->member, $slot);
    $this->travelTo($slot->starts_at);
    $write = 'eloquent.creating: '.SessionDeduction::class;
    Event::listen($write, fn () => throw new RuntimeException('Synthetic write failure'));
    try {
        expect(fn () => $engine->recordAttendance($admin, $booking, 'attended'))->toThrow(RuntimeException::class, 'Synthetic write failure');
    } finally {
        Event::forget($write);
    }
    expect($balance->refresh()->credits_remaining)->toBe(1)->and($booking->refresh()->status)->toBe('reserved');
    $this->assertDatabaseCount('attendance_outcomes', 0);
    $this->assertDatabaseCount('session_deductions', 0);

    Event::fake([TrainingEvent::class]);
    DB::transaction(function () use ($engine, $admin, $booking) {
        $engine->recordAttendance($admin, $booking, 'attended');
        Event::assertNotDispatched(TrainingEvent::class);
    });
    Event::assertDispatchedTimes(TrainingEvent::class, 1);
    expect($balance->refresh()->credits_remaining)->toBe(0);
    expect(fn () => DB::transaction(fn () => $balance->update(['credits_remaining' => -1])))->toThrow(QueryException::class);
});

it('keeps a real prepaid balance untouched by the Phase 05 QR flow', function () {
    $admin = User::factory()->admin()->create();
    $member = User::factory()->create();
    $service = trainingService();
    $balance = trainingBalance($member, $admin, trainingPackage($service, 3));
    $offer = ServiceOffering::create(['name' => 'Synthetic gym pass', 'type' => 'day_pass',
        'base_price_cents' => 1000, 'duration' => 8, 'duration_unit' => 'hours', 'published' => true, 'entry_privileges' => 'Synthetic staffed entry']);
    $purchase = app(RequestOffering::class)->submit($member->member, $offer, 'base', 1000, 'purchase');
    $cash = PaymentMethod::query()->where('channel', 'cash')->sole();
    app(ConfirmPayment::class)->confirm(app(RecordPayment::class)->submit($purchase, $cash, $admin), $admin);
    config(['entry.mode' => 'synthetic', 'entry.repeat_seconds' => 90,
        'entry.rules' => [['offering_id' => $offer->id, 'service_type' => 'day_pass', 'privileges' => 'Synthetic staffed entry', 'all_day' => true]]]);
    $qr = app(MemberQrCards::class)->card($member->member, $member);
    $decision = app(GymEntry::class)->checkIn($admin, 'qr', $qr->payload, (string) Str::uuid());
    expect($decision['decision'])->toBe('granted')->and($balance->refresh()->credits_remaining)->toBe(3);
    $this->assertDatabaseCount('session_deductions', 0);
});
