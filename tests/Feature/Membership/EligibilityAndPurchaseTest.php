<?php

use App\Models\Member;
use App\Models\MemberRateVerification;
use App\Models\MembershipTerm;
use App\Models\Promotion;
use App\Models\PurchaseRequest;
use App\Models\RateCategory;
use App\Models\ServiceOffering;
use App\Models\User;
use App\Services\OfferingPricing;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function syntheticOffer(array $attributes = []): ServiceOffering
{
    return ServiceOffering::create([
        'type' => 'membership', 'name' => 'Synthetic term plan', 'base_price_cents' => 100050,
        'duration' => 4, 'duration_unit' => 'weeks', 'published' => true,
        'benefits' => 'Synthetic benefits', 'entry_privileges' => 'Synthetic entry terms', ...$attributes,
    ]);
}

function syntheticTerm(Member $member, ServiceOffering $offering, CarbonImmutable $start, CarbonImmutable $end): MembershipTerm
{
    $term = new MembershipTerm;
    $term->forceFill([
        'service_offering_id' => $offering->id, 'starts_at' => $start, 'expires_at' => $end,
        'snapshot' => ['offering' => ['name' => $offering->name], 'total_cents' => $offering->base_price_cents],
    ]);
    $member->terms()->save($term);

    return $term;
}

function syntheticPurchase(int $price = 100050, string $option = 'base', string $purpose = 'purchase'): array
{
    return ['price_option' => $option, 'expected_price_cents' => $price, 'purpose' => $purpose];
}

it('requires staff review for identification-based rates and applies the approved price only after review', function () {
    $user = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $offering = syntheticOffer();
    $category = RateCategory::create(['name' => 'Synthetic identification category', 'requires_identification' => true, 'active' => true]);
    $offering->rates()->create(['rate_category_id' => $category->id, 'price_cents' => 85525]);

    $this->actingAs($user)->post(route('member.membership.eligibility', $category))->assertRedirect();
    $review = MemberRateVerification::query()->sole();
    expect($review->status)->toBe('pending');
    $this->patch(route('admin.eligibility.update', $review), ['decision' => 'approved', 'identification_checked' => true])->assertForbidden();
    $this->post(route('member.membership.purchase', $offering), syntheticPurchase(85525, 'rate:'.$category->id))->assertSessionHasErrors('price_option');

    $this->actingAs($admin)->patch(route('admin.eligibility.update', $review), ['decision' => 'approved'])->assertSessionHasErrors('identification_checked');
    $this->patch(route('admin.eligibility.update', $review), ['decision' => 'approved', 'identification_checked' => true])->assertRedirect();
    $this->assertDatabaseHas('member_rate_verifications', ['id' => $review->id, 'status' => 'approved', 'reviewed_by' => $admin->id, 'identification_checked' => true]);
    expect($review->fresh()->reviewed_at)->not->toBeNull();

    $this->actingAs($user)->get(route('member.membership.offering', $offering))->assertInertia(fn (Assert $page) => $page
        ->where('prices.rate:'.$category->id.'.price_cents', 85525));
    $this->post(route('member.membership.purchase', $offering), syntheticPurchase(85525, 'rate:'.$category->id))->assertRedirect(route('member.membership.index'));
    $this->assertDatabaseHas('purchase_requests', ['member_id' => $user->member->id, 'rate_category_id' => $category->id, 'total_cents' => 85525, 'status' => 'pending_payment']);
});

it('records rejection reasons and lets members request a later review without changing the audit trail', function () {
    $user = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $category = RateCategory::create(['name' => 'Demo eligibility category', 'active' => true]);
    $this->actingAs($user)->post(route('member.membership.eligibility', $category))->assertRedirect();
    $review = MemberRateVerification::query()->sole();

    $this->actingAs($admin)->patch(route('admin.eligibility.update', $review), ['decision' => 'rejected'])->assertSessionHasErrors('reason');
    $this->patch(route('admin.eligibility.update', $review), ['decision' => 'rejected', 'reason' => 'Supporting information was not available.'])->assertRedirect();
    $this->assertDatabaseHas('member_rate_verifications', ['id' => $review->id, 'status' => 'rejected', 'reviewed_by' => $admin->id]);
    $this->assertDatabaseHas('admin_audit_events', ['subject_id' => $review->id, 'action' => 'eligibility_rejected']);

    $this->actingAs($user)->get(route('member.membership.index', ['tab' => 'rates']))->assertInertia(fn (Assert $page) => $page
        ->where('reviews.0.rejection_reason', 'Supporting information was not available.'));
    $this->post(route('member.membership.eligibility', $category))->assertRedirect();
    $this->assertDatabaseHas('member_rate_verifications', ['id' => $review->id, 'status' => 'pending', 'reviewed_by' => null]);
    $this->assertDatabaseCount('member_rate_verifications', 1);
});

it('applies a single available promotion with exact rounding and rejects an expired one', function () {
    $offering = syntheticOffer(['base_price_cents' => 9999]);
    $today = OfferingPricing::businessDate();
    $promotion = Promotion::create(['name' => 'Synthetic percentage', 'discount_type' => 'percentage', 'discount_value' => 1250, 'starts_on' => $today, 'ends_on' => $today, 'active' => true]);
    $promotion->offerings()->attach($offering);
    $expired = Promotion::create(['name' => 'Expired demo', 'discount_type' => 'fixed', 'discount_value' => 500, 'starts_on' => '2000-01-01', 'ends_on' => '2000-01-02', 'active' => true]);
    $expired->offerings()->attach($offering);
    $this->actingAs(User::factory()->create());

    $this->get(route('member.membership.index', ['tab' => 'promotions']))->assertInertia(fn (Assert $page) => $page
        ->has('promotions.data', 1)->where('promotions.data.0.offerings.0.id', $offering->id));
    $this->post(route('member.membership.purchase', $offering), syntheticPurchase(9499, 'promotion:'.$expired->id))->assertSessionHasErrors('price_option');
    $this->post(route('member.membership.purchase', $offering), syntheticPurchase(8749, 'promotion:'.$promotion->id.'+rate:1'))->assertSessionHasErrors('price_option');
    $this->post(route('member.membership.purchase', $offering), syntheticPurchase(8749, 'promotion:'.$promotion->id))->assertRedirect(route('member.membership.index'));
    $this->assertDatabaseHas('purchase_requests', ['promotion_id' => $promotion->id, 'rate_category_id' => null, 'base_price_cents' => 9999, 'total_cents' => 8749]);
});

it('restricts promotions to approved eligible accounts and starts their date window in Manila', function () {
    $offering = syntheticOffer();
    $category = RateCategory::create(['name' => 'Restricted category', 'active' => true]);
    $member = User::factory()->create()->member;
    $promotion = Promotion::create([
        'name' => 'Restricted promotion', 'discount_type' => 'fixed', 'discount_value' => 20050,
        'starts_on' => '2026-12-11', 'ends_on' => '2026-12-11', 'active' => true, 'rate_category_id' => $category->id,
    ]);
    $promotion->offerings()->attach($offering);

    $this->travelTo(CarbonImmutable::parse('2026-12-10 15:59:59', 'UTC'));
    $this->actingAs($member->user)->post(route('member.membership.eligibility', $category))->assertRedirect();
    $review = MemberRateVerification::query()->sole();
    $this->actingAs(User::factory()->admin()->create())->patch(route('admin.eligibility.update', $review), ['decision' => 'approved'])->assertRedirect();
    $quote = syntheticPurchase(80000, 'promotion:'.$promotion->id);
    $this->actingAs($member->user)->post(route('member.membership.purchase', $offering), $quote)->assertSessionHasErrors('price_option');
    $this->travel(1)->second();
    $this->actingAs(User::factory()->create())->post(route('member.membership.purchase', $offering), $quote)->assertSessionHasErrors('price_option');
    $this->actingAs($member->user)->post(route('member.membership.purchase', $offering), $quote)->assertRedirect(route('member.membership.index'));
    $this->assertDatabaseCount('purchase_requests', 1);
});

it('rejects client prices and activation fields, preserves the quote, and creates no entitlement', function () {
    $user = User::factory()->create();
    $offering = syntheticOffer();
    $route = route('member.membership.purchase', $offering);

    $this->actingAs($user)->post($route, syntheticPurchase(1))->assertSessionHasErrors('price_option');
    $this->post($route, [...syntheticPurchase(), 'status' => 'active', 'starts_at' => now()->toIso8601String(), 'price' => '1.00'])
        ->assertSessionHasErrors(['status', 'starts_at', 'price']);
    $this->post($route, syntheticPurchase())->assertRedirect(route('member.membership.index'));
    $this->post($route, syntheticPurchase())->assertSessionHasErrors('price_option');

    $offering->update(['base_price_cents' => 150000, 'duration' => 3, 'name' => 'Changed synthetic plan']);
    $purchase = PurchaseRequest::query()->sole();
    expect($purchase->total_cents)->toBe(100050)
        ->and($purchase->snapshot['offering']['duration'])->toBe(4)
        ->and($purchase->snapshot['offering']['name'])->toBe('Synthetic term plan');
    $this->assertDatabaseCount('membership_terms', 0);
    $this->get(route('member.membership.index'))->assertInertia(fn (Assert $page) => $page
        ->where('membershipStatus', 'none')->where('purchases.data.0.status', 'pending_payment'));
});

it('creates a pending day pass request and prevents pass renewals or unowned plan renewals', function () {
    $dayPass = syntheticOffer(['type' => 'day_pass', 'duration' => 6, 'duration_unit' => 'hours']);
    $plan = syntheticOffer();
    $this->actingAs(User::factory()->create());

    foreach ([$dayPass, $plan] as $offering) {
        $this->post(route('member.membership.purchase', $offering), syntheticPurchase(purpose: 'renewal'))->assertSessionHasErrors('purpose');
    }

    $this->post(route('member.membership.purchase', $dayPass), syntheticPurchase())->assertRedirect(route('member.membership.index'));
    $purchase = PurchaseRequest::query()->sole();
    expect($purchase->snapshot['offering']['duration_unit'])->toBe('hours');
    $this->assertDatabaseCount('membership_terms', 0);
});

it('shows server-calculated upcoming, active and expired membership states and permits a pending renewal', function () {
    $now = CarbonImmutable::parse('2026-12-11 12:00:00', 'UTC');
    $this->travelTo($now);
    $user = User::factory()->create();
    $offering = syntheticOffer();
    $term = syntheticTerm($user->member, $offering, $now->addMinute(), $now->addDay());

    $this->actingAs($user)->get(route('member.membership.index'))->assertInertia(fn (Assert $page) => $page->where('membershipStatus', 'upcoming'));
    $this->travel(1)->minute();
    $this->get(route('member.membership.index'))->assertInertia(fn (Assert $page) => $page->where('membershipStatus', 'active'));
    $this->travelTo($now->addDay());
    $this->get(route('member.membership.index'))->assertInertia(fn (Assert $page) => $page->where('membershipStatus', 'expired'));

    $this->post(route('member.membership.purchase', $offering), syntheticPurchase(purpose: 'renewal'))->assertRedirect(route('member.membership.index'));
    $this->assertDatabaseHas('purchase_requests', ['purpose' => 'renewal', 'status' => 'pending_payment']);
    expect($term->fresh()->expires_at->toIso8601String())->toBe($now->addDay()->toIso8601String());
    $this->assertDatabaseCount('membership_terms', 1);
});

it('keeps private membership history scoped to the session owner and reports auditably retained records', function () {
    $other = User::factory()->create();
    $viewer = User::factory()->create();
    $offering = syntheticOffer();
    syntheticTerm($other->member, $offering, now()->subDay(), now()->addDay());

    $this->actingAs($viewer)->get(route('member.membership.index', ['tab' => 'history', 'member_id' => $other->member->id]))
        ->assertInertia(fn (Assert $page) => $page->has('terms.data', 0));

    $this->actingAs(User::factory()->admin()->create())->post(route('admin.members.archive', $other->member), ['reason' => 'Synthetic closure'])->assertRedirect();
    $this->get(route('admin.members.show', $other->member))
        ->assertInertia(fn (Assert $page) => $page->has('terms.data', 1)->where('membershipStatus', 'active'));
    expect(fn () => DB::table('users')->where('id', $other->id)->delete())->toThrow(QueryException::class);
});
