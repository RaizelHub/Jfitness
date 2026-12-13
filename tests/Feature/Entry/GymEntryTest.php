<?php

use App\Models\MemberQrIdentifier;
use App\Models\MembershipTerm;
use App\Models\PaymentMethod;
use App\Models\ServiceOffering;
use App\Models\User;
use App\Services\ConfirmPayment;
use App\Services\MemberQrCards;
use App\Services\RecordPayment;
use App\Services\RequestOffering;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function entryFixture(string $type = 'membership', bool $confirm = true): array
{
    config(['payments.fulfillment.mode' => 'synthetic', 'payments.fulfillment.business_cutoff' => '04:00']);
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();
    $offer = ServiceOffering::create([
        'name' => 'Synthetic gym entry', 'type' => $type, 'base_price_cents' => 76540,
        'duration' => 4, 'duration_unit' => 'hours', 'entry_privileges' => 'Synthetic open gym', 'published' => true,
    ]);
    config(['entry.mode' => 'synthetic', 'entry.repeat_seconds' => 10, 'entry.rules' => [[
        'offering_id' => $offer->id, 'service_type' => $type, 'privileges' => 'Synthetic open gym', 'all_day' => true,
    ]]]);
    $purchase = app(RequestOffering::class)->submit($user->member, $offer, 'base', 76540, 'purchase');
    $method = PaymentMethod::firstOrCreate(['channel' => 'cash'], ['name' => 'Synthetic cash', 'active' => true]);
    $payment = app(RecordPayment::class)->submit($purchase, $method, $admin);

    if ($confirm) {
        app(ConfirmPayment::class)->confirm($payment, $admin);
    }

    return [$admin, $user, app(MemberQrCards::class)->card($user->member, $user)->payload, $offer, $payment];
}

function entryInput(string $identifier, string $method = 'qr', ?string $id = null): array
{
    return ['method' => $method, 'identifier' => $identifier, 'request_id' => $id ?? (string) Str::uuid()];
}

it('authorizes a confirmed active membership and leaves the entitlement snapshot intact', function () {
    [$admin, $user, $qr] = entryFixture();
    $term = $user->member->terms()->sole();
    $term->forceFill(['snapshot' => [...$term->snapshot, 'synthetic_prepaid_sessions' => 12]])->save();
    $snapshot = $term->snapshot;

    $this->actingAs($admin)->postJson(route('admin.check-in.preview'), ['method' => 'qr', 'identifier' => $qr])
        ->assertOk()->assertJsonPath('reason', 'eligible')->assertJsonPath('member.number', $user->member->number);
    $this->assertDatabaseCount('gym_visits', 0);

    $this->postJson(route('admin.check-in.store'), entryInput($qr))
        ->assertOk()->assertJsonPath('decision', 'granted')->assertJsonPath('visitCount', 1)
        ->assertJsonPath('term.status', 'active')->assertJsonPath('term.service_type', 'membership');
    $token = $user->createToken('Synthetic Android', ['mobile:member'], now()->addDay())->plainTextToken;
    Auth::forgetGuards();
    Auth::shouldUse('web');
    $response = $this->withToken($token)->getJson('/api/v1/visits');
    $response
        ->assertOk()->assertJsonPath('data.0.business_date', now('Asia/Manila')->toDateString());
    $this->assertDatabaseHas('gym_visits', ['member_id' => $user->member->id, 'membership_term_id' => $term->id, 'admin_id' => $admin->id, 'method' => 'qr']);
    $this->assertDatabaseHas('entry_attempts', ['member_id' => $user->member->id, 'decision' => 'granted', 'reason' => 'authorized']);
    expect($term->fresh()->snapshot)->toBe($snapshot);
});

it('uses a confirmed day pass for an authorized check-in', function () {
    [$admin, $user, $qr] = entryFixture(type: 'day_pass');

    $this->actingAs($admin)->postJson(route('admin.check-in.store'), entryInput($qr))
        ->assertOk()->assertJsonPath('decision', 'granted')->assertJsonPath('term.service_type', 'day_pass');
    $this->assertDatabaseHas('gym_visits', ['membership_term_id' => $user->member->entitlements()->sole()->id]);
    expect($user->member->terms()->exists())->toBeFalse();
});

it('uses inclusive starts and exclusive expirations from the confirmed term', function () {
    $start = CarbonImmutable::parse('2026-12-12 03:00:00 UTC');
    $this->travelTo($start);
    [$admin, , $qr] = entryFixture();
    $this->actingAs($admin);

    $this->travelTo($start->subSecond());
    $this->postJson(route('admin.check-in.store'), entryInput($qr))->assertJsonPath('decision', 'denied')->assertJsonPath('reason', 'upcoming');

    $this->travelTo($start);
    $this->postJson(route('admin.check-in.store'), entryInput($qr))->assertJsonPath('decision', 'granted');

    $this->travelTo($start->addHours(4));
    $this->postJson(route('admin.check-in.store'), entryInput($qr))->assertJsonPath('decision', 'denied')->assertJsonPath('reason', 'expired');
    $this->assertDatabaseCount('gym_visits', 1);
    $this->assertDatabaseCount('entry_attempts', 3);
});

it('denies archived accounts even when their confirmed entitlement and QR are current', function () {
    [$admin, $user, $qr] = entryFixture();
    $user->member->forceFill(['archived_at' => now()])->save();

    $this->actingAs($admin)->postJson(route('admin.check-in.store'), entryInput($qr))
        ->assertJsonPath('decision', 'denied')->assertJsonPath('reason', 'inactive_account');
    $this->assertDatabaseCount('gym_visits', 0);
});

it('denies pending and rejected payments even if an orphan term exists', function () {
    [$admin, $user, $qr, $offer, $payment] = entryFixture(confirm: false);
    $term = new MembershipTerm;
    $term->forceFill([
        'purchase_request_id' => $payment->purchase_request_id, 'service_offering_id' => $offer->id,
        'starts_at' => now()->subHour(), 'expires_at' => now()->addHour(), 'snapshot' => $payment->purchase->snapshot,
    ]);
    $user->member->entitlements()->save($term);

    $this->actingAs($admin)->postJson(route('admin.check-in.store'), entryInput($qr))
        ->assertJsonPath('decision', 'denied')->assertJsonPath('reason', 'no_confirmed_entitlement');
    app(ConfirmPayment::class)->reject($payment, $admin, 'Synthetic rejection');
    $this->postJson(route('admin.check-in.store'), entryInput($qr))
        ->assertJsonPath('decision', 'denied')->assertJsonPath('reason', 'no_confirmed_entitlement');
    $this->assertDatabaseCount('gym_visits', 0);
});

it('rejects unknown, malformed and equipment QR payloads without storing the submitted code', function () {
    $admin = User::factory()->admin()->create();
    $unknown = MemberQrIdentifier::PREFIX.str_repeat('k', 43);
    $equipment = 'jfitness:equipment:v1:'.str_repeat('k', 43);

    foreach ([$unknown, 'invalid scan data', $equipment] as $raw) {
        $this->actingAs($admin)->postJson(route('admin.check-in.store'), entryInput($raw))
            ->assertOk()->assertJsonPath('decision', 'denied')->assertJsonPath('reason', 'invalid_identifier')->assertDontSee($raw);
    }

    $this->assertDatabaseCount('gym_visits', 0);
    expect(json_encode(DB::table('entry_attempts')->get(), JSON_THROW_ON_ERROR))->not->toContain($unknown)->not->toContain($equipment);
});

it('requires a configured approval policy and matches the historical privilege and Manila entry window', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-12 02:00:00 UTC'));
    [$admin, , $qr, $offer] = entryFixture();
    $this->actingAs($admin);
    config(['entry.mode' => 'disabled']);

    $this->postJson(route('admin.check-in.store'), entryInput($qr))->assertJsonPath('reason', 'policy_unconfigured');

    config(['entry.mode' => 'synthetic', 'entry.rules' => [[
        'offering_id' => $offer->id, 'service_type' => 'membership', 'privileges' => 'Synthetic open gym',
        'windows' => [['days' => [6], 'opens' => '10:30', 'closes' => '11:00']],
    ]]]);
    $this->postJson(route('admin.check-in.store'), entryInput($qr))->assertJsonPath('reason', 'privilege_denied');

    $this->travel(30)->minutes();
    $offer->update(['entry_privileges' => 'Changed catalog terms']);
    $this->postJson(route('admin.check-in.store'), entryInput($qr))->assertJsonPath('decision', 'granted');
    $this->travel(30)->minutes();
    $this->postJson(route('admin.check-in.store'), entryInput($qr))->assertJsonPath('reason', 'privilege_denied');
    $this->assertDatabaseCount('gym_visits', 1);
});

it('applies the same rules to manual member-number entry and rejects members and guests at admin endpoints', function () {
    [$admin, $user] = entryFixture();
    $data = entryInput(strtolower($user->member->number), 'member_number');

    $this->postJson(route('admin.check-in.store'), $data)->assertUnauthorized();
    $this->actingAs($user)->postJson(route('admin.check-in.store'), $data)->assertForbidden();
    $this->postJson(route('admin.check-in.preview'), ['method' => 'member_number', 'identifier' => $user->member->number])->assertForbidden();
    $this->get(route('admin.visits.index'))->assertForbidden();

    $this->actingAs($admin)->postJson(route('admin.check-in.store'), $data)->assertJsonPath('decision', 'granted');
    $this->assertDatabaseHas('gym_visits', ['member_id' => $user->member->id, 'method' => 'member_number']);
    config(['entry.mode' => 'disabled']);
    $this->postJson(route('admin.check-in.store'), [...$data, 'request_id' => (string) Str::uuid()])
        ->assertJsonPath('decision', 'denied')->assertJsonPath('reason', 'policy_unconfigured');
});

it('records a shared retry once, handles new IDs during the repeat window, and permits a later visit on the same day', function () {
    [$admin, $user, $qr] = entryFixture();
    $this->actingAs($admin);
    $data = entryInput($qr);
    $visitId = $this->postJson(route('admin.check-in.store'), $data)->assertJsonPath('decision', 'granted')->json('visit_id');
    $this->postJson(route('admin.check-in.store'), $data)
        ->assertJsonPath('decision', 'duplicate')->assertJsonPath('replayed', true)->assertJsonPath('visit_id', $visitId);
    $this->postJson(route('admin.check-in.store'), [...$data, 'identifier' => 'another QR'])->assertConflict();
    $this->assertDatabaseCount('entry_attempts', 1);

    $this->actingAs(User::factory()->admin()->create())->postJson(route('admin.check-in.store'), entryInput($user->member->number, 'member_number'))
        ->assertJsonPath('decision', 'duplicate')->assertJsonPath('reason', 'recently_recorded')->assertJsonPath('visit_id', $visitId);
    $this->travel(10)->seconds();
    $this->postJson(route('admin.check-in.store'), entryInput($qr))->assertJsonPath('decision', 'granted');
    $this->assertDatabaseCount('gym_visits', 2);
    expect(DB::table('gym_visits')->distinct()->count('business_date'))->toBe(1);
});

it('uses the Philippine calendar date for visits independently of payment cutoff and scopes member history to the session', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-11 15:59:55 UTC'));
    [$admin, $owner, $qr] = entryFixture();
    $this->actingAs($admin)->postJson(route('admin.check-in.store'), entryInput($qr))->assertJsonPath('decision', 'granted');
    $this->travel(10)->seconds();
    $this->postJson(route('admin.check-in.store'), entryInput($qr))->assertJsonPath('decision', 'granted')->assertJsonPath('visitCount', 1);
    $this->assertDatabaseHas('gym_visits', ['business_date' => '2026-12-11']);
    $this->assertDatabaseHas('gym_visits', ['business_date' => '2026-12-12']);

    $this->get(route('admin.visits.index', ['date' => '2026-12-12', 'search' => $owner->member->number]))
        ->assertInertia(fn (Assert $page) => $page->where('visits.total', 1)->where('visits.data.0.business_date', '2026-12-12'));

    $this->actingAs(User::factory()->create())->get(route('member.visits.index', ['member_id' => $owner->member->id]))
        ->assertInertia(fn (Assert $page) => $page->where('visits.total', 0));
    $this->actingAs($owner)->get(route('member.visits.index'))->assertInertia(fn (Assert $page) => $page->where('visits.total', 2));
    $this->get(route('member.dashboard'))->assertInertia(fn (Assert $page) => $page->where('visitCount', 2)->has('recentVisits', 2));
});

it('keeps a stable opaque code, protects ownership and audits revocation and replacement', function () {
    [$admin, $member, $qr] = entryFixture();
    $this->actingAs($member)->get(route('member.qr-card.show'))->assertInertia(fn (Assert $page) => $page
        ->where('payload', $qr)->where('membership.name', 'Synthetic gym entry')->where('membership.status', 'active'));
    $this->get(route('member.qr-card.show'))->assertInertia(fn (Assert $page) => $page->where('payload', $qr));
    $this->assertDatabaseCount('member_qr_identifiers', 1);
    expect($qr)->toMatch('/^jfitness:member:v1:[A-Za-z0-9_-]{43}$/')->not->toContain($member->member->number, $member->email);
    expect(DB::table('member_qr_identifiers')->value('payload'))->not->toBe($qr);

    $other = User::factory()->create();
    $this->actingAs($other)->get(route('member.qr-card.show', ['member_id' => $member->member->id]))
        ->assertInertia(fn (Assert $page) => $page->where('member.number', $other->member->number))
        ->assertDontSee($qr);
    $this->post(route('admin.members.qr.revoke', $member->member))->assertForbidden();

    $this->actingAs($admin)->post(route('admin.members.qr.revoke', $member->member))->assertRedirect();
    $this->postJson(route('admin.check-in.store'), entryInput($qr))->assertJsonPath('decision', 'denied')->assertJsonPath('reason', 'revoked_identifier');
    $this->assertDatabaseHas('member_qr_identifiers', ['member_id' => $member->member->id, 'revoked_by' => $admin->id, 'active_member_id' => null, 'payload' => null]);

    $this->actingAs($member)->get(route('member.qr-card.show'))->assertInertia(fn (Assert $page) => $page->where('payload', null));
    $this->post(route('member.qr-card.replace'))->assertRedirect(route('member.qr-card.show'));
    $replacement = $member->member->qrIdentifiers()->whereNotNull('active_member_id')->sole();
    expect($replacement->payload)->not->toBe($qr);
    $this->assertDatabaseHas('member_qr_identifiers', ['id' => $replacement->id, 'issued_by' => $member->id]);
    $this->actingAs($admin)->postJson(route('admin.check-in.store'), entryInput($replacement->payload))->assertJsonPath('decision', 'granted');
});

it('rate limits entry decisions for an administrator', function () {
    $this->actingAs(User::factory()->admin()->create());

    for ($i = 0; $i < 30; $i++) {
        $this->postJson(route('admin.check-in.store'), entryInput('unknown'))->assertOk();
    }

    $this->postJson(route('admin.check-in.store'), entryInput('unknown'))->assertTooManyRequests();
    $this->assertDatabaseCount('entry_attempts', 30);
});
